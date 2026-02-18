<?php

namespace App\Bundles\PaymentBundle\Message;

use App\Bundles\PaymentBundle\Enum\Gateway;
use App\Bundles\PaymentBundle\Enum\PaymentStatus;

final class ProcessApprovedPaymentMessage
{
    public function __construct(
        private readonly int $paymentId,
        private readonly string $gatewayId,
        private readonly Gateway $gateway,
        private readonly PaymentStatus $previousStatus
    ) {}

    public function getPaymentId(): int
    {
        return $this->paymentId;
    }

    public function getGatewayId(): string
    {
        return $this->gatewayId;
    }

    public function getGateway(): Gateway
    {
        return $this->gateway;
    }

    public function getPreviousStatus(): PaymentStatus
    {
        return $this->previousStatus;
    }
}