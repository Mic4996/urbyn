<?php

namespace App\Bundles\PluginsBundle\Enum\Booking;

enum DeliveryType: string
{
    case PICKUP = 'pickup';
    case DELIVERY = 'delivery';

    public function getLabel(): string
    {
        return match($this) {
            self::DELIVERY => 'Entrega',
            self::PICKUP => 'Retirada no Local',
        };
    }

}
