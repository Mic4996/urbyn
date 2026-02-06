<?php

namespace App\Bundles\PaymentBundle\Service\Gateway\MercadoPago;

use App\Bundles\PaymentBundle\Config\MercadoPagoGatewayConfig;
use App\Bundles\PaymentBundle\Contract\GatewaySyncInterface;
use App\Bundles\PaymentBundle\Entity\MercadoPagoConnectAccount;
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
        private readonly MercadoPagoGatewayConfig $gatewayConfig,
        private readonly LoggerInterface $logger
    ) {}

    public function supports(string $gatewayName): bool {
        return $gatewayName === Gateway::MERCADOPAGO->value;
    }

    public function getRemoteStatus(Payment $payment): ?PaymentStatus
    {
        // Pega a conta vinculada no ato da criação do pagamento
        $sellerAccount = $payment->getConnectedAccount();
        
        // Garante que, se houver conta, ela seja do Mercado Pago
        if ($sellerAccount !== null && !($sellerAccount instanceof MercadoPagoConnectAccount)) {
            $this->logger->error("[MPSync] Conflito de gateway no pagamento " . $payment->getId());
            return null; 
        }

        // TOKEN: Usa o da conta conectada ou o da plataforma (fallback)
        $accessToken = $sellerAccount?->getAccessToken() ?? $this->gatewayConfig->getAccessToken();

        if (!$accessToken) {
            $this->logger->error("[MPSync] Access Token não configurado.");
            return null;
        }

        $mpPayment = match (true) {
            $payment->getGatewayTransactionId() !== null => $this->paymentService->getRemotePayment($payment->getGatewayTransactionId(), $accessToken),
            $payment->getGatewaySessionId() !== null => $this->paymentService->getRemotePayment($payment->getGatewaySessionId(), $accessToken),
            default => $this->paymentService->findRemotePaymentByReference((string)$payment->getId(), $accessToken)
        };

        if ($mpPayment === null) {
            if ($payment->isExpired()) {
                $this->logger->info("[MPSync] Pagamento não encontrado e expirado localmente.", ['id' => $payment->getId()]);
                return PaymentStatus::EXPIRED;
            }
            return null;
        }

        if (!$mpPayment) {
            return null;
        }

        $mpStatus = $mpPayment->status ?? null;
        return match ($mpStatus) {
            'approved' => PaymentStatus::PAID,
            'rejected' => PaymentStatus::FAILED,
            'cancelled', 'expired' => PaymentStatus::EXPIRED,
            'in_process', 'pending' => PaymentStatus::PENDING,
            default => null
        };
    }
}