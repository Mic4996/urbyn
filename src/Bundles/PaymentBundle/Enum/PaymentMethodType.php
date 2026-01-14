<?php

namespace App\Bundles\PaymentBundle\Enum;

enum PaymentMethodType: string
{
    case CARD = 'card';
    case PIX = 'pix';
    case BOLETO = 'boleto';
    case UNKNOWN = 'unknown';

    public function label(): string
    {
        return match($this) {
            self::CARD => 'Cartão de Crédito',
            self::PIX => 'Pix',
            self::BOLETO => 'Boleto',
            self::UNKNOWN => 'Não identificado',
        };
    }

    public function isPix(): bool
    {
        return $this === self::PIX;
    }

    public function isBoleto(): bool
    {
        return $this === self::BOLETO;
    }

    public function isCard(): bool
    {
        return $this === self::CARD;
    }
}
