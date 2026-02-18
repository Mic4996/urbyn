<?php

namespace App\Bundles\OrderBundle\Event;

use App\Entity\Abstracts\AbstractOrder;
use Symfony\Contracts\EventDispatcher\Event;

class OrderPaymentAttemptFailedEvent extends Event
{
    public function __construct(
        private readonly AbstractOrder $order,
        private readonly int $paymentId,
        private readonly int $attemptsRemaining,
        private readonly string $failureReason = ''
    ) {}

    public function getOrder(): AbstractOrder
    {
        return $this->order;
    }

    public function getPaymentId(): int
    {
        return $this->paymentId;
    }

    public function getAttemptsRemaining(): int
    {
        return $this->attemptsRemaining;
    }

    public function getFailureReason(): string
    {
        return $this->failureReason;
    }
}