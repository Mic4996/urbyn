<?php

namespace App\Event\Order;

use App\Entity\Abstracts\AbstractOrder;
use Symfony\Contracts\EventDispatcher\Event;

/**
 * Evento genérico para transições de ciclo de vida de pedidos no Urbyn.
 */
class OrderLifecycleEvent extends Event
{
    // Constantes para padronizar os nomes dos eventos
    public const CREATED = 'order.lifecycle.created';
    public const COMPLETED = 'order.lifecycle.completed';

    public function __construct(
        private readonly AbstractOrder $order,
        private readonly string $pluginContext = 'generic'
    ) {}

    public function getOrder(): AbstractOrder 
    { 
        return $this->order; 
    }

    public function getPluginContext(): string 
    { 
        return $this->pluginContext; 
    }

    public function isContext(string $context): bool
    {
        return $this->pluginContext === $context;
    }
}