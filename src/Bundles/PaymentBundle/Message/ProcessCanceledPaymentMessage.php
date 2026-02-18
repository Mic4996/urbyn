<?php

namespace App\Bundles\PaymentBundle\Message;

use App\Bundles\PaymentBundle\Enum\Gateway;

final class ProcessCanceledPaymentMessage
{
    public function __construct(
        private readonly int $paymentId,
        private readonly string $gatewayId,
        private readonly Gateway $gateway
    ) {}

    public function getPaymentId(): int { return $this->paymentId; }
    public function getGatewayId(): string { return $this->gatewayId; }
    public function getGateway(): Gateway { return $this->gateway; }
}