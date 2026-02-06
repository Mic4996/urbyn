<?php

namespace App\Event\Order;

use App\Entity\Abstracts\AbstractOrder;
use App\Enum\OrderStatus;
use App\Enum\ActionSource;
use Symfony\Contracts\EventDispatcher\Event;

class OrderCanceledEvent extends Event
{
    public const NAME = 'order.canceled';

    public function __construct(
        private readonly AbstractOrder $order,
        private readonly OrderStatus $previousStatus,
        private readonly string $reason = '',
        private readonly ActionSource $source
    ) {}

    public function getOrder(): AbstractOrder { return $this->order; }
    
    public function getReason(): string { return $this->reason; }
    
    public function getPreviousStatus(): OrderStatus { return $this->previousStatus; }

    public function getSource(): ActionSource { return $this->source; }
}