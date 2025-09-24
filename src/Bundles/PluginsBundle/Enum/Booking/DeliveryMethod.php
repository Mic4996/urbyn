<?php

namespace App\Bundles\PluginsBundle\Enum\Booking;

enum DeliveryMethod: string
{
    case PICKUP = 'pickup';
    case DELIVERY = 'delivery';

    public function getTranslatedName(): string
    {
        return match ($this) {
            self::PICKUP => 'Retirada na loja',
            self::DELIVERY => 'Entrega',
        };
    }

}
