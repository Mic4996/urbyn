<?php

namespace App\Event\Order;

use App\Entity\Abstracts\AbstractOrder;
use Symfony\Contracts\EventDispatcher\Event;

/**
 * Evento genérico para transições de ciclo de vida de pedidos no Urbyn.
 * @deprecated
 */
class OrderLifecycleEvent extends Event
{
    // Constantes para padronizar os nomes dos eventos
    public const CREATED = 'order.lifecycle.created';
    public const COMPLETED = 'order.lifecycle.completed';

    public function __construct(
        private readonly AbstractOrder $order
    ) {}

    public function getOrder(): AbstractOrder 
    { 
        return $this->order; 
    }
}