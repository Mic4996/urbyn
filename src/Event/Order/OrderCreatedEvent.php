<?php

namespace App\Event\Order;

use App\Entity\Abstracts\AbstractOrder;
use Symfony\Contracts\EventDispatcher\Event;

/**
 * Disparado quando um pedido é finalizado pelo cliente e entra no sistema.
 */
class OrderCreatedEvent extends Event
{
    public const NAME = 'order.created';

    public function __construct(
        private readonly AbstractOrder $order
    ) {}

    public function getOrder(): AbstractOrder 
    { 
        return $this->order; 
    }
}