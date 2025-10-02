<?php

namespace App\Bundles\PluginsBundle\Enum\Booking;

enum BookingOrderStatus: string
{
    case DRAFT = 'draft';
    case PENDING = 'pending';
    case CONFIRMED = 'confirmed';
    case CANCELED = 'canceled';
    case REJECTED = 'rejected';
    case DELIVERED = 'delivered';

    public function getTranslatedName(): string
    {
        return match ($this) {
            self::DRAFT => 'Rascunho',
            self::PENDING => 'Pendente',
            self::CONFIRMED => 'Confirmado',
            self::CANCELED => 'Cancelado',
            self::REJECTED => 'Rejeitado',
            self::DELIVERED => 'Entregue',
        };
    }
}