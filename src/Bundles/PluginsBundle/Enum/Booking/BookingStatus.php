<?php

namespace App\Bundles\PluginsBundle\Enum\Booking;

enum BookingStatus: string
{
    case PENDING = 'pending';
    case CONFIRMED = 'confirmed';
    case CANCELED = 'canceled';
    case REJECTED = 'rejected';
    case DELIVERED = 'delivered';

    public function getTranslatedName(): string
    {
        return match ($this) {
            self::PENDING => 'Pendente',
            self::CONFIRMED => 'Confirmado',
            self::CANCELED => 'Cancelado',
            self::REJECTED => 'Rejeitado',
            self::DELIVERED => 'Entregue',
        };
    }
}
