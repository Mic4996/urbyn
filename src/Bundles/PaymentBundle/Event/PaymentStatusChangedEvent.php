<?php

namespace App\Bundles\PaymentBundle\Event;

use App\Bundles\PaymentBundle\Enum\PaymentContextType;
use App\Bundles\PaymentBundle\Enum\PaymentStatus;
use Symfony\Contracts\EventDispatcher\Event;

/** @deprecated */
final class PaymentStatusChangedEvent extends Event
{
    public function __construct(
        public readonly int $paymentId,
        public readonly PaymentContextType $contextType,
        public readonly PaymentStatus $previousStatus,
        public readonly PaymentStatus $newStatus,
        public readonly ?string $gatewayName = null,
        public readonly ?int $contextReferenceId = null, // ex: order_id, subscription_id, etc.
    ) {}
}
