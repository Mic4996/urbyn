<?php

namespace App\Enum;

enum OrderChangeField: string
{
    case STATUS = 'status';
    case PAYMENT_METHOD = 'payment_method';
    case DELIVERY_TYPE = 'delivery_type';
    case ADDRESS = 'address';
    case SCHEDULED_AT_DELIVERY = 'scheduled_at_delivery';
    case SCHEDULED_AT_PICKUP = 'scheduled_at_pickup';
    case DELIVERY_ADDRESS = 'delivery_address';
    case PICKUP_ADDRESS = 'pickup_address';
    case COUPON = 'coupon';

/**
     * Retorna o nome amigável para exibição no histórico.
     */
    public function label(): string
    {
        return match ($this) {
            self::STATUS => 'Status do pedido',
            self::PAYMENT_METHOD => 'Método de pagamento',
            self::DELIVERY_TYPE => 'Tipo de entrega',
            self::ADDRESS => 'Endereço',
            self::SCHEDULED_AT_DELIVERY => 'Data de entrega',
            self::SCHEDULED_AT_PICKUP => 'Data de retirada',
            self::DELIVERY_ADDRESS => 'Endereço de entrega',
            self::PICKUP_ADDRESS => 'Endereço de retirada',
            self::COUPON => 'Cupom de desconto',
        };
    }

    /**
     * Retorna um ícone do Lucide correspondente ao campo.
     */
    public function icon(): string
    {
        return match ($this) {
            self::STATUS => 'lucide:refresh-cw',
            self::PAYMENT_METHOD => 'lucide:credit-card',
            self::DELIVERY_TYPE => 'lucide:truck',
            self::SCHEDULED_AT_DELIVERY, self::SCHEDULED_AT_PICKUP => 'lucide:calendar',
            self::DELIVERY_ADDRESS, self::PICKUP_ADDRESS, self::ADDRESS => 'lucide:map-pin',
            self::COUPON => 'lucide:ticket',
        };
    }

    // methodos is para cada value
    public function isStatus(): bool
    {
        return $this === self::STATUS;
    }

    public function isPaymentMethod(): bool
    {
        return $this === self::PAYMENT_METHOD;
    }

    public function isDeliveryType(): bool
    {
        return $this === self::DELIVERY_TYPE;
    }

    public function isAddress(): bool
    {
        return $this === self::ADDRESS;
    }

    public function isScheduledAtDelivery(): bool
    {
        return $this === self::SCHEDULED_AT_DELIVERY;
    }

    public function isScheduledAtPickup(): bool
    {
        return $this === self::SCHEDULED_AT_PICKUP;
    }

    public function isCoupon(): bool
    {
        return $this === self::COUPON;
    }

    public function isDeliveryAddress(): bool
    {
        return $this === self::DELIVERY_ADDRESS;
    }

    public function isPickupAddress(): bool
    {
        return $this === self::PICKUP_ADDRESS;
    }
    
}
