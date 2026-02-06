<?php

namespace App\Bundles\Plugins\Booking\Event;

use Symfony\Contracts\EventDispatcher\Event;

class BookingStockEvent extends Event
{
    /**
     * @param int $delta A diferença a ser aplicada (ex: -1500 para baixa, +1500 para reposição)
     * @param int $itemId ID do item para busca direta
     */
    public function __construct(
        private readonly int $itemId,
        private readonly int $delta
    ) {}

    public function getItemId(): int
    {
        return $this->itemId;
    }

    public function getDelta(): int
    {
        return $this->delta;
    }
}