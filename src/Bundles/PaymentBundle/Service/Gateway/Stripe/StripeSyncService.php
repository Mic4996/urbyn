<?php

namespace App\Bundles\PaymentBundle\Service\Gateway\Stripe;

use App\Bundles\PaymentBundle\Contract\GatewaySyncInterface;
use App\Bundles\PaymentBundle\Entity\Payment;
use App\Bundles\PaymentBundle\Enum\Gateway;
use App\Bundles\PaymentBundle\Enum\PaymentStatus;
use Psr\Log\LoggerInterface;
use Stripe\Exception\ApiErrorException;
use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;

#[AutoconfigureTag('app.payment_gateway_syncer')]
class StripeSyncService implements GatewaySyncInterface
{
    public function __construct(
        private readonly StripePaymentService $stripePaymentService,
        private readonly LoggerInterface $logger
    ) {
    }

    public function supports(Gateway $gateway): bool
    {
        return $gateway === Gateway::STRIPE;
    }

    public function getRemoteStatus(Payment $payment): ?PaymentStatus
    {
        // Priorizamos o TransactionId (pi_...), se não houver, usamos a Session (cs_...)
        $id = $payment->getGatewayTransactionId() ?? $payment->getGatewaySessionId();

        if (!$id) {
            $this->logger->warning('[StripeSyncService] Tentativa de sincronizar pagamento sem IDs de gateway.', [
                'payment_id' => $payment->getId()
            ]);
            return null;
        }

        try {

            $intent = $this->stripePaymentService->getPaymentIntent($id);
            if ($intent) {
                if (!$payment->getGatewayTransactionId() && $intent->id) {
                    $payment->setGatewayTransactionId($intent->id);
                }

                return $this->mapStripeStatus($intent->status);
            }

            if ($intent === null && $payment->isExpired()) {
                return PaymentStatus::EXPIRED;
            }

            if ($intent === null) {
                return null;
            }

            return $this->mapStripeStatus($intent->status);

        } catch (ApiErrorException $e) {
            $this->logger->error('[StripeSyncService] Erro ao consultar API', [
                'id' => $id,
                'error' => $e->getMessage()
            ]);
        }

        return null;
    }

    /**
     * Traduz os diversos status do Stripe para o Enum PaymentStatus do Urbyn
     */
    private function mapStripeStatus(string $stripeStatus): PaymentStatus
    {
        return match ($stripeStatus) {
            'succeeded', 'paid' => PaymentStatus::PAID,
            'processing'        => PaymentStatus::PROCESSING,
            'requires_action', 
            'requires_payment_method', 
            'requires_confirmation' => PaymentStatus::REQUIRES_ACTION,
            'canceled'          => PaymentStatus::CANCELED,
            'expired'           => PaymentStatus::EXPIRED,
            default             => PaymentStatus::FAILED,
        };
    }
}