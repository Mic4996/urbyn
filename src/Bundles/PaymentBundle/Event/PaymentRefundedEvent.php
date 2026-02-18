<?php

namespace App\Bundles\PaymentBundle\Event;

use App\Bundles\PaymentBundle\Enum\Gateway;
use App\Bundles\PaymentBundle\Enum\PaymentStatus;

/**
 * Disparado quando um estorno é processado (REFUNDED)
 */
final class PaymentRefundedEvent extends AbstractPaymentEvent {

    public function __construct(
        private readonly Gateway $gateway,
        private readonly string $gatewayId, // ID no Stripe (ch_...) ou MP
        private readonly int $amount,
        private readonly int $paymentId,
        private readonly ?PaymentStatus $previousStatus = null
    ) {
        parent::__construct($gateway, $gatewayId, $paymentId, $previousStatus);
    }

    public function getAmount(): int
    {
        return $this->amount;
    }
}