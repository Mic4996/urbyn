<?php

namespace App\Bundles\PaymentBundle\Event;

use App\Bundles\PaymentBundle\Enum\Gateway;
use App\Bundles\PaymentBundle\Enum\PaymentStatus;
use Symfony\Contracts\EventDispatcher\Event;

abstract class AbstractPaymentEvent extends Event
{
    public function __construct(
        private readonly Gateway $gateway,
        private readonly string $gatewayId, // ID no Stripe (ch_...) ou MP
        private readonly ?int $paymentId = null,
        private readonly ?PaymentStatus $previousStatus = null
    ) {}

    public function getGateway(): Gateway
    {
        return $this->gateway;
    }

    public function getGatewayId(): string
    {
        return $this->gatewayId;
    }

    public function getPreviousStatus(): ?PaymentStatus
    {
        return $this->previousStatus;
    }

    public function getPaymentId(): ?int
    {
        return $this->paymentId;
    }

    public function was(PaymentStatus $status): bool
    {
        return $this->previousStatus === $status;
    }
}