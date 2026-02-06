<?php

namespace App\Bundles\PaymentBundle\Event;

use App\Bundles\PaymentBundle\Enum\Gateway;
use App\Bundles\PaymentBundle\Enum\PaymentContextType;
use App\Bundles\PaymentBundle\Enum\PaymentStatus;
use App\Enum\ActionSource;

/**
 * Disparado quando um estorno é processado (REFUNDED)
 */
final class PaymentRefundedEvent extends AbstractPaymentEvent {

    private ActionSource $actionSource;
    private string $reason;

    public function __construct(
        Gateway $gateway,
        string $gatewayId,
        PaymentContextType $contextType,
        PaymentStatus $oldStatus,
        PaymentStatus $newStatus,
        int $paymentId,
        ActionSource $actionSource,
        string $reason
    ) {
        $this->actionSource = $actionSource;
        $this->reason = $reason;
        parent::__construct($gateway, $gatewayId, $contextType, $oldStatus, $newStatus, $paymentId);
    }

    public function getActionSource(): ActionSource
    {
        return $this->actionSource;
    }

    public function getReason(): string
    {
        return $this->reason;
    }
}