<?php

namespace App\Event\Order;

use App\Entity\Abstracts\AbstractOrder;
use App\Enum\OrderStatus;
use Symfony\Contracts\EventDispatcher\Event;

/** @deprecated */
class OrderUpdatedEvent extends Event
{
    public const NAME = 'order.updated';

    public function __construct(
        private readonly AbstractOrder $order,
        private readonly ?OrderStatus $oldStatus,
        private readonly OrderStatus $newStatus,
        private readonly array $changedFields = [] // Ex: ['scheduledAt', 'deliveryAddressText']
    ) {}

    public function getOrder(): AbstractOrder { return $this->order; }
    public function getOldStatus(): ?OrderStatus { return $this->oldStatus; }
    public function getNewStatus(): OrderStatus { return $this->newStatus; }
    public function hasFieldChanged(string $field): bool { return in_array($field, $this->changedFields); }
}