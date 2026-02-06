<?php

namespace App\Bundles\PaymentBundle\Event;

use App\Bundles\PaymentBundle\Enum\Gateway;
use App\Bundles\PaymentBundle\Enum\PaymentContextType;
use App\Bundles\PaymentBundle\Enum\PaymentStatus;
use Symfony\Contracts\EventDispatcher\Event;

abstract class AbstractPaymentEvent extends Event
{
    public function __construct(
        private readonly Gateway $gateway,
        private readonly string $gatewayId, // ID no Stripe (ch_...) ou MP
        private readonly PaymentContextType $contextType,
        private readonly PaymentStatus $previousStatus,
        private readonly PaymentStatus $newStatus,
        private readonly ?int $paymentId = null, // ID local no DB (nullable se ainda não localizado)
        private readonly ?int $contextReferenceId = null, // ex: order_id
    ) {}

    public function getGateway(): Gateway
    {
        return $this->gateway;
    }

    public function getGatewayId(): string
    {
        return $this->gatewayId;
    }

    public function getContextType(): PaymentContextType
    {
        return $this->contextType;
    }

    public function getPreviousStatus(): PaymentStatus
    {
        return $this->previousStatus;
    }

    public function getNewStatus(): PaymentStatus
    {
        return $this->newStatus;
    }

    public function getPaymentId(): ?int
    {
        return $this->paymentId;
    }

    public function getContextReferenceId(): ?int
    {
        return $this->contextReferenceId;
    }

    // Helpers de semântica
    public function is(PaymentStatus $status): bool
    {
        return $this->newStatus === $status;
    }

    public function was(PaymentStatus $status): bool
    {
        return $this->previousStatus === $status;
    }
}