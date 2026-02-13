<?php

namespace App\Bundles\PaymentBundle\Service\Gateway\Stripe;

use App\Bundles\PaymentBundle\Config\StripeGatewayConfig;
use App\Bundles\PaymentBundle\Entity\Payment;
use App\Bundles\PaymentBundle\Enum\PaymentFeeCollectionStatus;
use App\Bundles\PaymentBundle\Factory\StripeClientFactory;
use App\Bundles\PaymentBundle\Repository\PaymentRepository;
use App\Bundles\PaymentBundle\Util\StripeIdHelper;
use Doctrine\ORM\EntityManagerInterface;
use Psr\Log\LoggerInterface;

class StripeFeeCollectorService
{
    public function __construct(
        private readonly StripeClientFactory $stripeClientFactory,
        private readonly StripeGatewayConfig $config,
        private readonly PaymentRepository $paymentRepository,
        private readonly EntityManagerInterface $em,
        private readonly LoggerInterface $logger
    ) {
    }

    public function collectProcessingFees(string $paymentId): void
    {
        try {
            $stripeClient = $this->stripeClientFactory->create();
            // Recupera o Intent com as expansões necessárias para o Reversal
            $intent = match (true) {
                // Se for Session (cs_...), busca a sessão e depois o intent expandido
                StripeIdHelper::isSession($paymentId) => (function() use ($stripeClient, $paymentId) {
                    $session = $stripeClient->checkout->sessions->retrieve($paymentId);
                    if (!$session->payment_intent) return null;
                    
                    return $stripeClient->paymentIntents->retrieve($session->payment_intent, [
                        'expand' => ['latest_charge']
                    ]);
                })(),

                // Se já for Intent (pi_...), recupera direto com a expansão
                StripeIdHelper::isIntent($paymentId) => $stripeClient->paymentIntents->retrieve($paymentId, [
                    'expand' => ['latest_charge']
                ]),

                default => null
            };

            if (!$intent) {
                $this->logger->error("[Stripe] Intent não localizado para coleta de taxas.", ['id' => $paymentId]);
                return;
            }

            // O ID da transferência para a conta conectada fica em $charge->transfer
            $piId = $intent->id;
            // Busca o pagamento pelo ID local que enviamos no metadado
            $localPaymentId = $intent->metadata->local_payment_id ?? null;
            
            if (!$localPaymentId) {
                $this->logger->error("[Stripe] Webhook PI sem local_payment_id nos metadados.", ['pi' => $piId]);
                return;
            }

            /** @var Payment|null $payment */
            $payment = $this->paymentRepository->find($localPaymentId);

            if (!$payment) {
                $this->logger->error("[Stripe] Pagamento local não encontrado.", ['id' => $localPaymentId]);
                return;
            }

            // Verificar se a coleta esta pendente o falha caso nao esteja retornar
            if ($payment->getFeeCollectionStatus() !== PaymentFeeCollectionStatus::PENDING && $payment->getFeeCollectionStatus() !== PaymentFeeCollectionStatus::FAILED) {
                $this->logger->info("[Stripe] Coleta de taxas já processada ou não necessária para este pagamento.", [
                    'payment_id' => $localPaymentId,
                    'status' => $payment->getFeeCollectionStatus()->value
                ]);
                return;
            }

            // Se ainda estava como 'cs_...', agora salvamos o 'pi_...' definitivo
            if ($payment->getGatewayTransactionId() !== $piId) {
                $payment->setGatewayTransactionId($piId);
            }

            /** @var \Stripe\Charge $charge */
            $charge = $intent->latest_charge;

            // Se for nulo, espera um pouco e tenta buscar o charge novamente para atualizar os dados
            if (!$charge->transfer) {
                $this->logger->info("[Stripe] Transferência não encontrada de imediato. Aguardando 3 segundos...");
                sleep(3);
                $charge = $stripeClient->charges->retrieve($charge->id);
            }

            // O ID da transferência para a conta conectada fica em $charge->transfer
            $transferId = $charge->transfer; 

            if (!$transferId) {
                $this->logger->warning("[Stripe] Não foi possível encontrar um ID de transferência para o charge.", [
                    'charge_id' => $charge->id
                ]);
                return;
            }   
            
            $methodType = $intent->payment_method_types[0] ?? 'card';

            // Identificar se o cartão é internacional
            $isInternational = false;
            if ($methodType === 'card' && isset($charge->payment_method_details->card)) {
                $country = $charge->payment_method_details->card->country;
                if ($country !== 'BR') {
                    $isInternational = true;
                    $this->logger->info("[Stripe] Cartão internacional detectado.", ['country' => $country]);
                }
            }

             // Se for internacional, aplicamos uma taxa extra (exemplo: +1.5%)
             if ($isInternational) {
                $this->logger->info("[Stripe] Aplicando taxa extra para cartão internacional.", ['original_method' => $methodType]);
                $methodType .= '_international';
            }

            $amountCents = (int)$payment->getAmount();
            // Calcula o custo exato baseado no método de pagamento
            $processingCost = $this->calculateExactCost($amountCents, $methodType, $isInternational);

            if ($processingCost <= 0) return;

            // Executa o Reversal (Puxa o custo da conta do vendedor de volta para a plataforma)
            $stripeClient->transfers->createReversal($transferId, [
                'amount' => $processingCost,
                'description' => "Custo de processamento Urbyn ($methodType)",
                'metadata' => [
                    'tipo' => 'custo_processamento',
                    'metodo' => $methodType,
                    'projeto' => 'Urbyn',
                    'info' => "Taxa recuperada referente ao custo do gateway ($methodType)"
                ],
            ]);

            $payment->setGatewayFee($processingCost);
            $payment->setFeeCollectionStatus(PaymentFeeCollectionStatus::COLLECTED);
            
            $this->em->flush();

            $this->logger->info("[Stripe] Custo de processamento coletado.", [
                'intent' => $piId,
                'cost' => $processingCost,
                'method' => $methodType
            ]);

        } catch (\Exception $e) {
            
            $payment->setFeeCollectionStatus(PaymentFeeCollectionStatus::FAILED);
            $this->em->flush();

            $this->logger->error("[Stripe] Falha ao coletar custo de processamento.", [
                'error' => $e->getMessage(),
                'intent' => $piId
            ]);
        }
    }

    private function calculateExactCost(int $amountCents, string $method, bool $isInternational = false): int
    {
        if ($method === 'pix') {
            $percentage = $this->config->getPixPercentageFee();
            $fixed = $this->config->getPixFixedFee();
        } elseif ($method === 'boleto' || $method === 'ticket') {
            $percentage = $this->config->getTicketPercentageFee();
            $fixed = $this->config->getTicketFixedFee();
        } else {
            // Default: Cartão de Crédito
            $percentage = $this->config->getCreditCardPercentageFee();
            
            // Se for internacional, somamos o extra (ex: 3.99 + 2.0)
            if ($isInternational) {
                $percentage += $this->config->getCreditCardInternationalExtra();
            }
            
            $fixed = $this->config->getCreditCardFixedFee();
        }

        $variableFee = ($amountCents * $percentage) / 100;
        
        return (int) round($variableFee + $fixed);
    }
}