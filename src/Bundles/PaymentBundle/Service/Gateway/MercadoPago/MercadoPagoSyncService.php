<?php

namespace App\Bundles\PaymentBundle\Service\Gateway\MercadoPago;

use App\Bundles\PaymentBundle\Contract\GatewaySyncInterface;
use App\Bundles\PaymentBundle\Entity\Payment;
use App\Bundles\PaymentBundle\Enum\Gateway;
use App\Bundles\PaymentBundle\Enum\PaymentStatus;
use Psr\Log\LoggerInterface;
use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;

#[AutoconfigureTag('app.payment_gateway_syncer')]
class MercadoPagoSyncService implements GatewaySyncInterface
{
    public function __construct(
        private readonly MercadoPagoPaymentService $paymentService,
        private readonly LoggerInterface $logger
    ) {}

    public function supports(Gateway $gateway): bool {
        return $gateway === Gateway::MERCADOPAGO;
    }

    public function getRemoteStatus(Payment $payment): ?PaymentStatus
    {
        try {
            // Obter token
            $accessToken = $this->paymentService->getSellerAccessToken($payment);
            $resourceId = $payment->getGatewayTransactionId() !== null ? (int)$payment->getGatewayTransactionId() : null;
            $mpPayment = $this->paymentService->getRemotePayment(
                $accessToken,
                (string)$payment->getId(),
                $resourceId
            );
            if ($mpPayment === null) {
                return $payment->isExpired() ? PaymentStatus::EXPIRED : null;
            }

            $mpStatus = $mpPayment->status ?? null;
            return match ($mpStatus) {
                'approved' => PaymentStatus::PAID,
                'rejected' => PaymentStatus::FAILED,
                'cancelled', 'expired' => PaymentStatus::EXPIRED,
                'in_process', 'pending' => PaymentStatus::PENDING,
                default => null
            };
        } catch (\RuntimeException $e) {
            $this->logger->warning('[MercadoPagoSyncService] Falha ao sincronizar status remoto.',
                ['payment_id' => $payment->getId(), 'error' => $e->getMessage()]
            );
            return null;
        }
    }
}