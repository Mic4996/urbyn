<?php

namespace App\Bundles\PaymentBundle\MessageHandler;

use App\Bundles\PaymentBundle\Message\SyncMercadoPagoPaymentMessage;
use App\Bundles\PaymentBundle\Message\ProcessApprovedPaymentMessage;
use App\Bundles\PaymentBundle\Message\ProcessCanceledPaymentMessage;
use App\Bundles\PaymentBundle\Enum\Gateway;
use App\Bundles\PaymentBundle\Enum\PaymentStatus;
use App\Bundles\PaymentBundle\Message\ProcessExpiredPaymentMessage;
use App\Bundles\PaymentBundle\Config\MercadoPagoGatewayConfig;
use App\Bundles\PaymentBundle\Entity\Payment;
use App\Bundles\PaymentBundle\Repository\PaymentRepository;
use App\Bundles\PaymentBundle\Service\Gateway\MercadoPago\MercadoPagoPaymentService;
use Psr\Log\LoggerInterface;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;
use Symfony\Component\Messenger\MessageBusInterface;

#[AsMessageHandler]
final class SyncMercadoPagoPaymentHandler
{
    public function __construct(
        private readonly PaymentRepository $paymentRepository,
        private readonly MercadoPagoPaymentService $paymentService,
        private readonly MessageBusInterface $bus,
        private readonly LoggerInterface $logger
    ) {}

    public function __invoke(SyncMercadoPagoPaymentMessage $message): void
    {
        $resourceId = $message->getResourceId();
        $localPaymentId = $message->getLocalPaymentId();

        try {

            /** @var Payment|null $payment */
            $payment = $this->paymentRepository->findOneBy([
                'id' => $localPaymentId,
                'gateway' => Gateway::MERCADOPAGO->value
            ]);

            if (!$payment) {
                $this->logger->info(
                    '[MP Worker] Pagamento não encontrado localmente.',
                    ['resource_id' => $resourceId, 'local_id' => $localPaymentId]
                );
                return;
            }

            if (!$payment || $payment->getStatus()->isFinal()) {
                return;
            }

            // Obter token
            $accessToken = $this->paymentService->getSellerAccessToken($payment);
            $mpPayment = $this->paymentService->getRemotePayment(
                $accessToken, $localPaymentId, $resourceId, 
            );
            if (!$mpPayment) {
                $this->logger->info(
                    '[MP Worker] Pagamento não encontrado no Mercado Pago.',
                    ['resource_id' => $resourceId, 'local_id' => $message->getLocalPaymentId()]
                );
                return;
            }

            $newStatus = $this->mapStatus($mpPayment->status);

            // Identificadores para as mensagens
            $localId = $payment->getId();
            $remoteId = $mpPayment->mpId;
            $sessionId = $payment->getGatewaySessionId();

            match ($newStatus) {
                PaymentStatus::PAID => $this->bus->dispatch(new ProcessApprovedPaymentMessage(
                    $localId, (string) $remoteId, Gateway::MERCADOPAGO, $payment->getStatus() 
                )),
                
                PaymentStatus::EXPIRED => $sessionId ? $this->bus->dispatch(new ProcessExpiredPaymentMessage(
                    $localId, (string) $sessionId, Gateway::MERCADOPAGO
                )) : $this->logger->warning("[MP Sync] Falha ao expirar: SessionId nulo no Pagamento #$localId"),

                PaymentStatus::CANCELED => $sessionId ? $this->bus->dispatch(new ProcessCanceledPaymentMessage(
                    $localId, (string) $sessionId, Gateway::MERCADOPAGO
                )) : $this->logger->warning("[MP Sync] Falha ao cancelar: SessionId nulo no Pagamento #$localId"),

                default => null
            };

        } catch (\Throwable $e) {
            $this->logger->error('[MP Worker] Falha ao sincronizar.', ['id' => $resourceId, 'error' => $e->getMessage()]);
            throw $e; // Força o retry do Messenger
        }
    }

    private function mapStatus(string $mpStatus): PaymentStatus
    {
        return match($mpStatus) {
            'approved' => PaymentStatus::PAID,
            'rejected' => PaymentStatus::FAILED,
            'cancelled' => PaymentStatus::CANCELED,
            'expired' => PaymentStatus::EXPIRED,
            'in_process', 'pending' => PaymentStatus::PENDING,
            'refunded' => PaymentStatus::REFUNDED,
            default => PaymentStatus::PENDING
        };
    }
}