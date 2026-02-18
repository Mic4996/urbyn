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

        match ($payment->getGateway()) {
            Gateway::MERCADOPAGO => $this->bus->dispatch(
                new SyncMercadoPagoPaymentMessage(
                    localPaymentId: (string)$payment->getId()
                )
            ),
            Gateway::STRIPE => $this->bus->dispatch(
                new SyncStripePaymentMessage($payment->getGatewayTransactionId() ?? $payment->getGatewaySessionId())
            ),
            default => null
        };
    }
}