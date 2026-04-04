<?php

namespace App\Bundles\Plugins\Booking\Event;

use App\Bundles\Plugins\Booking\Entity\Item;
use Symfony\Contracts\EventDispatcher\Event;

class BeforeCatalogItemUpdatedEvent extends Event {
    public const NAME = 'booking.catalog_item.before_updated';
    public function __construct(private readonly Item $item) {}
    public function getItem(): Item { return $this->item; }
}