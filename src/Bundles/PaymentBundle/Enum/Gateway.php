<?php

namespace App\Bundles\PaymentBundle\Enum;

enum Gateway: string
{
    case STRIPE = 'stripe';
    case MERCADOPAGO = 'mercadopago';

    public function getLabel(): string
    {
        return match($this) {
            self::STRIPE => 'Stripe',
            self::MERCADOPAGO => 'Mercado Pago',
        };
    }

    public function isStripe(): bool
    {
        return $this === self::STRIPE;
    }

    public function isMercadoPago(): bool
    {
        return $this === self::MERCADOPAGO;
    }
}