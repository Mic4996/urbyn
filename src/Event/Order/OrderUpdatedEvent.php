<?php

namespace App\Event\Order;

use App\Entity\Abstracts\AbstractOrder;
use App\Enum\OrderStatus;
use Symfony\Contracts\EventDispatcher\Event;

class OrderUpdatedEvent extends Event
{
    public const NAME = 'order.updated';

    public function __construct(
        private readonly AbstractOrder $order,
        private readonly ?OrderStatus $oldStatus,
        private readonly OrderStatus $newStatus,
        private readonly string $pluginContext = 'generic', // Ex: 'booking', 'shop', etc.
        private readonly array $changedFields = [] // Ex: ['scheduledAt', 'deliveryAddressText']
    ) {}

    public function getOrder(): AbstractOrder { return $this->order; }
    public function getOldStatus(): ?OrderStatus { return $this->oldStatus; }
    public function getNewStatus(): OrderStatus { return $this->newStatus; }

    /**
     * Permite ao Subscriber verificar se ele deve processar este evento.
     */
    public function isContext(string $context): bool
    {
        return $this->pluginContext === $context;
    }

    public function hasFieldChanged(string $field): bool { return in_array($field, $this->changedFields); }
}