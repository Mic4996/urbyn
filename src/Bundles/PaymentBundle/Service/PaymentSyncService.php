<?php

namespace App\Bundles\PaymentBundle\Service;

use App\Bundles\PaymentBundle\Entity\Payment;
use App\Bundles\PaymentBundle\Enum\Gateway;
use App\Bundles\PaymentBundle\Message\SyncMercadoPagoPaymentMessage;
use App\Bundles\PaymentBundle\Message\SyncStripePaymentMessage;
use Symfony\Component\Messenger\MessageBusInterface;

class PaymentSyncService
{
    public function __construct(
        private readonly MessageBusInterface $bus
    ) {}

    public function sync(Payment $payment): void
    {
        if ($payment->getStatus()->isFinal()) {
            return;
        }

        // Usamos trim() para garantir que espaços em branco não passem como ID válido
        $transactionId = trim((string) $payment->getGatewayTransactionId());
        $sessionId = trim((string) $payment->getGatewaySessionId());

        // Atribui o TransactionId se não for vazio, caso contrário tenta a Session
        $gatwayId = !empty($transactionId) ? $transactionId : (!empty($sessionId) ? $sessionId : null);

        match ($payment->getGateway()) {
            Gateway::MERCADOPAGO => $this->bus->dispatch(
                new SyncMercadoPagoPaymentMessage(
                    localPaymentId: (string)$payment->getId()
                )
            ),
            Gateway::STRIPE => $this->bus->dispatch(
                new SyncStripePaymentMessage($gatwayId)
            ),
            default => null
        };
    }
}