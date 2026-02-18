<?php

namespace App\Event;

use Symfony\Contracts\EventDispatcher\Event;

class StockAdjustmentEvent extends Event
{
    /**
     * @param int $itemId ID do recurso (pode ser um ID de Produto, de Item de Booking, etc)
     * @param int $delta Quantidade a somar (+) ou subtrair (-)
     */
    public function __construct(
        private readonly int $itemId,
        private readonly int $delta
    ) {}

    public function getItemId(): int { return $this->itemId; }
    public function getDelta(): int { return $this->delta; }
}