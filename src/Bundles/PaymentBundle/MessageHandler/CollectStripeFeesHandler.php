<?php

namespace App\Bundles\PaymentBundle\MessageHandler;

use App\Bundles\PaymentBundle\Message\CollectStripeFeesMessage;
use App\Bundles\PaymentBundle\Config\StripeGatewayConfig;
use App\Bundles\PaymentBundle\Entity\Payment;
use App\Bundles\PaymentBundle\Enum\PaymentFeeCollectionStatus;
use App\Bundles\PaymentBundle\Factory\StripeClientFactory;
use App\Bundles\PaymentBundle\Repository\PaymentRepository;
use App\Bundles\PaymentBundle\Util\StripeIdHelper;
use Doctrine\ORM\EntityManagerInterface;
use Psr\Log\LoggerInterface;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;

#[AsMessageHandler]
class CollectStripeFeesHandler
{
    public function __construct(
        private readonly StripeClientFactory $stripeClientFactory,
        private readonly StripeGatewayConfig $config,
        private readonly PaymentRepository $paymentRepository,
        private readonly EntityManagerInterface $em,
        private readonly LoggerInterface $logger
    ) {}

    public function __invoke(CollectStripeFeesMessage $message)
    {
        try {

            $paymentId = $message->getPaymentIntentId();
            
            // Definimos a variável fora para estar disponível nos catches
            $payment = null;

            $this->logger->info("[CollectStripeFeesHandler] Iniciando coleta de taxas para PaymentIntent.", [
                'payment_intent_id' => $paymentId
            ]);

            $this->em->wrapInTransaction(function () use ($paymentId) { 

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
                    throw new \RuntimeException("[Stripe] Intent não localizado para ID: $paymentId");
                }

                // O ID da transferência para a conta conectada fica em $charge->transfer
                $piId = $intent->id;
                // Busca o pagamento pelo ID local que enviamos no metadado
                $localPaymentId = $intent->metadata->local_payment_id ?? null;
                
                if (!$localPaymentId) {
                    $this->logger->error("[Stripe] PI sem local_payment_id nos metadados.", ['pi' => $intent->id]);
                    return; // Erro de configuração, não adianta retry
                }

                /** @var Payment|null $payment */
                $payment = $this->paymentRepository->find($localPaymentId);
                if (!$payment) {
                    $this->logger->error("[Stripe] Pagamento local não encontrado.", ['id' => $localPaymentId]);
                    return; 
                }

                // Bloqueio de Idempotência
                if ($payment->getFeeCollectionStatus() === PaymentFeeCollectionStatus::COLLECTED) {
                    return;
                }
                
                // Se ainda estava como 'cs_...', agora salvamos o 'pi_...' definitivo
                if ($payment->getGatewayTransactionId() !== $piId) {
                    $payment->setGatewayTransactionId($piId);
                }

                /** @var \Stripe\Charge $charge */
                $charge = $intent->latest_charge;
                $transferId = $charge->transfer ?? null;
                if (!$transferId) {
                    throw new \RuntimeException("[Stripe] Transferência ainda não disponível para o PI: {$intent->id}");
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
                if ($processingCost > 0) {
                    // Executa o Reversal na API do Stripe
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
                }

                $this->logger->info("[CollectStripeFeesHandler] Custo de processamento coletado.", [
                    'intent' => $piId,
                    'cost' => $processingCost,
                    'method' => $methodType
                ]);
            });
        } catch (\Stripe\Exception\ApiErrorException $e) {
            $payment->setFeeCollectionStatus(PaymentFeeCollectionStatus::FAILED);
            $this->em->flush();
            throw $e; // Permite o retry do Messenger
        } catch (\Throwable $e) {
            $this->logger->critical("[CollectStripeFeesHandler] Erro inesperado.", [
                'id' => $paymentId,
                'error' => $e->getMessage()
            ]);
            throw $e; // Permite o retry do Messenger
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