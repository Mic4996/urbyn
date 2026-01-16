<?php

namespace App\Event\Order;

use App\Entity\Abstracts\AbstractOrder;
use App\Enum\OrderActionSource;
use App\Enum\OrderChangeField;
use Symfony\Contracts\EventDispatcher\Event;

/**
 * Disparado quando dados do pedido (data, endereço, observações) são alterados,
 * independente de mudança de status.
 */
class OrderFieldsUpdatedEvent extends Event
{
    public const NAME = 'order.fields_updated';

    public function __construct(
        private readonly AbstractOrder $order,
        private readonly array $changedFields,
        private readonly OrderActionSource $source,
        private readonly ?string $note = null
    ) {}

    public function getOrder(): AbstractOrder { return $this->order; }
    
    public function getSource(): OrderActionSource { return $this->source; }

    public function getChangedFields(): array { return $this->changedFields; }

    public function hasFieldChanged(OrderChangeField $field): bool 
    { 
        return in_array($field, $this->changedFields, true); 
    }
    
    public function getNote(): ?string { return $this->note; }
}