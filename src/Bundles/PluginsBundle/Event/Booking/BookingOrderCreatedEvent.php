<?php

namespace App\Bundles\PluginsBundle\Event\Booking;

use App\Bundles\PluginsBundle\Entity\Booking\BookingOrder;
use Symfony\Contracts\EventDispatcher\Event;

class BookingOrderCreatedEvent extends Event
{
    public const NAME = 'booking.order.created';

    public function __construct(private readonly BookingOrder $order) {}

    public function getOrder(): BookingOrder
    {
        return $this->order;
    }
}