<?php

namespace App\Bundles\PaymentBundle\Message;

use App\Bundles\PaymentBundle\Enum\Gateway;

final class ProcessExpiredPaymentMessage
{
    public function __construct(
        private readonly int $paymentId,
        private readonly string $gatewaySessionId,
        private readonly Gateway $gateway
    ) {}

    public function getPaymentId(): int { return $this->paymentId; }
    public function getGatewaySessionId(): string { return $this->gatewaySessionId; }
    public function getGateway(): Gateway { return $this->gateway; }
}