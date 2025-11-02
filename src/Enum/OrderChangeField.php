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
