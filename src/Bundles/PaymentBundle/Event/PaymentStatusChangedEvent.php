<?php

namespace App\Bundles\PaymentBundle\Event;

use App\Bundles\PaymentBundle\Enum\PaymentContextType;
use App\Bundles\PaymentBundle\Enum\PaymentStatus;

final class PaymentStatusChangedEvent
{
    public function __construct(
        public readonly int $paymentId,
        public readonly PaymentContextType $contextType,
        public readonly PaymentStatus $previousStatus,
        public readonly PaymentStatus $newStatus,
        public readonly ?int $contextReferenceId = null, // ex: order_id, subscription_id, etc.
    ) {}
}
