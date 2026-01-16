<?php

namespace App\Event\Order;

use App\Entity\Abstracts\AbstractOrder;
use App\Enum\OrderStatus;
use App\Enum\OrderActionSource;
use Symfony\Contracts\EventDispatcher\Event;

class OrderStatusChangedEvent extends Event
{
    public const NAME = 'order.status_changed';

    public function __construct(
        private readonly AbstractOrder $order,
        private readonly OrderStatus $oldStatus,
        private readonly OrderStatus $newStatus,
        private readonly OrderActionSource $source,
        private readonly ?string $reason = null,
    ) {}

    public function getOrder(): AbstractOrder { return $this->order; }
    public function getOldStatus(): OrderStatus { return $this->oldStatus; }
    public function getNewStatus(): OrderStatus { return $this->newStatus; }
    public function getReason(): ?string { return $this->reason; }
    public function getSource(): OrderActionSource { return $this->source; }
}