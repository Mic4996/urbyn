<?php

namespace App\Bundles\Core\Enum\Order;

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

    // Icon
    public function getIcon(): string
    {
        return match($this) {
            self::DELIVERY => 'lucide:truck',
            self::PICKUP => 'lucide:store',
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
