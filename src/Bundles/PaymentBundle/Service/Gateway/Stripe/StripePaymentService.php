<?php

namespace App\Bundles\PaymentBundle\Service\Gateway\Stripe;

use App\Bundles\PaymentBundle\Entity\Payment;
use App\Bundles\PaymentBundle\Enum\Gateway;
use App\Bundles\PaymentBundle\Enum\PaymentMethodType;
use App\Bundles\PaymentBundle\Enum\PaymentStatus;
use App\Bundles\PaymentBundle\Factory\StripeClientFactory;
use App\Bundles\PaymentBundle\Repository\PaymentRepository;
use App\Bundles\PaymentBundle\Util\StripeIdHelper;
use Psr\Log\LoggerInterface;
use Stripe\Exception\ApiErrorException;
use Stripe\PaymentIntent;

class StripePaymentService
{
    public function __construct(
        private readonly StripeClientFactory $stripeClientFactory,
        private readonly PaymentRepository $paymentRepository,
        private readonly LoggerInterface $logger
    ) {
    }

    /**
     * Sincroniza o pagamento local com o estado atual do Stripe e valida se está aprovado.
     *
     * @throws \RuntimeException se o pagamento não estiver aprovado ou não for encontrado.
     */
    public function syncAndValidatePayment(string $gatewayId): Payment
    {
        $paymentIntent = $this->getPaymentIntent($gatewayId);

        if (!$paymentIntent || $paymentIntent->status !== 'succeeded') {
            $this->logger->error('[StripePaymentService] Intent não encontrado ou não aprovado.', ['id' => $gatewayId]);
            throw new \RuntimeException('Pagamento não confirmado no Stripe.');
        }
        
        // ID do pagemanto local que enviamos no metadado
        $localPaymentId = $paymentIntent->metadata->local_payment_id ?? null;
        if (!$localPaymentId) {
            $this->logger->error('[StripePaymentService] PaymentIntent sem local_payment_id nos metadados.', ['pi' => $paymentIntent->id]);
            throw new \RuntimeException('Pagamento local não identificado.');
        }
            
        /** @var Payment|null $payment */
        $payment = $this->paymentRepository->findOneBy(['id' => $localPaymentId, 'gateway' => Gateway::STRIPE->value]);
        if (!$payment) {
            $this->logger->error('[StripePaymentService] Pagamento não encontrado no banco local.', ['id' => $localPaymentId]);
            throw new \RuntimeException('Pagamento local não encontrado.');
        }

        // Enriquecemos os dados
        $methodType = PaymentMethodType::tryFrom($paymentIntent->payment_method_types[0] ?? '') ?? PaymentMethodType::UNKNOWN;
       
        // O Stripe retorna o timestamp em segundos. 
        $stripeTimestamp = $paymentIntent->created; 
        // Se houver charges (cobranças), a primeira costuma ter o timestamp mais preciso da transação
        if (!empty($paymentIntent->charges->data)) {
            $stripeTimestamp = $paymentIntent->charges->data[0]->created;
        }

        $paidAt = (new \DateTimeImmutable())->setTimestamp($stripeTimestamp);
        $payment->setGatewayTransactionId($paymentIntent->id)
                ->setMethodType($methodType)
                ->setStatus(PaymentStatus::PAID)
                ->setPaidAt($paidAt);

        return $payment;
    }

    /**
     * Centraliza a recuperação do Intent, independente se recebemos um CS_ ou PI_.
     */
    public function getPaymentIntent(string $paymentId): ?PaymentIntent
    {
        $this->logger->debug('[StripePaymentService] Tentando recuperar PaymentIntent.', ['id' => $paymentId]);

        try {
            $stripeClient = $this->stripeClientFactory->create();

            $intent = match (true) {
                // Se for Session, recupera a sessão primeiro para achar o Intent
                StripeIdHelper::isSession($paymentId) => (function() use ($stripeClient, $paymentId) {
                    $session = $stripeClient->checkout->sessions->retrieve($paymentId);
                    if (!$session->payment_intent) {
                        return null;
                    }
                    return $stripeClient->paymentIntents->retrieve($session->payment_intent);
                })(),

                // Se for Intent, basta recuperar direto
                StripeIdHelper::isIntent($paymentId) => $stripeClient->paymentIntents->retrieve($paymentId),

                default => null
            };

            if ($intent) {
                $this->logger->debug('[StripePaymentService] PaymentIntent recuperado com sucesso.', ['pi' => $intent->id]);
            }else{
                $this->logger->debug('[StripePaymentService] PaymentIntent não encontrado.', ['id' => $paymentId]);
            }

            return $intent;
            
        } catch (ApiErrorException $e) {
            // Log de erro apenas para falhas reais de comunicação ou API
            $this->logger->error('[StripePaymentService] Falha ao recuperar PaymentIntent do Stripe', [
                'stripe_payment_id' => $paymentId,
                'error' => $e->getMessage()
            ]);
            
            return null;
        }
    }
}