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

    public function getIcon(): string
    {
        return match($this) {
            self::STRIPE => 'simple-icons:stripe',
            self::MERCADOPAGO => 'simple-icons:mercadopago',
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