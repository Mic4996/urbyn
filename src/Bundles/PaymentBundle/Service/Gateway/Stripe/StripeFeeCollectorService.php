<?php

namespace App\Bundles\PaymentBundle\Service\Gateway\Stripe;

use App\Bundles\PaymentBundle\Config\StripeGatewayConfig;
use App\Bundles\PaymentBundle\Entity\Payment;
use App\Bundles\PaymentBundle\Enum\PaymentFeeCollectionStatus;
use App\Bundles\PaymentBundle\Factory\StripeClientFactory;
use App\Bundles\PaymentBundle\Repository\PaymentRepository;
use Doctrine\ORM\EntityManagerInterface;
use Stripe\StripeClient;
use Psr\Log\LoggerInterface;

class StripeFeeCollectorService
{
    private StripeClient $stripeClient;

    public function __construct(
        private readonly StripeClientFactory $stripeClientFactory,
        private readonly StripeGatewayConfig $config,
        private readonly PaymentRepository $paymentRepository,
        private readonly EntityManagerInterface $em,
        private readonly LoggerInterface $logger
    ) {
        $this->stripeClient = $this->stripeClientFactory->create();
    }

    public function collectProcessingFees(string $paymentIntentId): void
    {

        try {
            // Recupera o PaymentIntent para ver o que aconteceu
            $intent = $this->stripeClient->paymentIntents->retrieve($paymentIntentId, [
                'expand' => ['latest_charge']
            ]);

            // Busca o pagamento pelo ID local que enviamos no metadado
            $localPaymentId = $intent->metadata->local_payment_id ?? null;
            
            if (!$localPaymentId) {
                $this->logger->error("[Stripe] Webhook PI sem local_payment_id nos metadados.", ['pi' => $paymentIntentId]);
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
            if ($payment->getGatewayTransactionId() !== $paymentIntentId) {
                $payment->setGatewayTransactionId($paymentIntentId);
            }

            /** @var \Stripe\Charge $charge */
            $charge = $intent->latest_charge;

            // Se for nulo, espera um pouco e tenta buscar o charge novamente para atualizar os dados
            if (!$charge->transfer) {
                $this->logger->info("[Stripe] Transferência não encontrada de imediato. Aguardando 3 segundos...");
                sleep(3);
                $charge = $this->stripeClient->charges->retrieve($charge->id);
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
            $amountCents = (int) round($payment->getAmount() * 100);

            // Calcula o custo exato baseado no método de pagamento
            $processingCost = $this->calculateExactCost($amountCents, $methodType);

            if ($processingCost <= 0) return;

            // Executa o Reversal (Puxa o custo da conta do vendedor de volta para a plataforma)
            $this->stripeClient->transfers->createReversal($transferId, [
                'amount' => $processingCost,
                'description' => "Custo de processamento Urbyn ($methodType)",
                'metadata' => [
                    'tipo' => 'custo_processamento',
                    'metodo' => $methodType,
                    'projeto' => 'Urbyn',
                    'info' => "Taxa recuperada referente ao custo do gateway ($methodType)"
                ],
            ]);

            $payment->setGatewayFee((float) ($processingCost / 100));
            $payment->setFeeCollectionStatus(PaymentFeeCollectionStatus::COLLECTED);
            
            $this->em->flush();

            $this->logger->info("[Stripe] Custo de processamento coletado.", [
                'intent' => $paymentIntentId,
                'cost' => $processingCost,
                'method' => $methodType
            ]);

        } catch (\Exception $e) {
            
            $payment->setFeeCollectionStatus(PaymentFeeCollectionStatus::FAILED);
            $this->em->flush();

            $this->logger->error("[Stripe] Falha ao coletar custo de processamento.", [
                'error' => $e->getMessage(),
                'intent' => $paymentIntentId
            ]);
        }
    }

    private function calculateExactCost(int $amount, string $method): int
    {
        if ($method === 'pix') {
            return (int) round(($amount * ($this->config->getPixPercentageFee() / 100)) + ($this->config->getPixFixedFee() * 100));
        }

        // Default: Cartão de Crédito
        return (int) round(($amount * ($this->config->getCreditCardPercentageFee() / 100)) + ($this->config->getCreditCardFixedFee() * 100));
    }
}