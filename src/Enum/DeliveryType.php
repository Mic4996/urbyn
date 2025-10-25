<?php

namespace App\Enum;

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

    public function isPickup(): bool
    {
        return $this === self::PICKUP;
    }

    public function isDelivery(): bool
    {
        return $this === self::DELIVERY;
    }
}
