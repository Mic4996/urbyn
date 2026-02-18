<?php

namespace App\Bundles\PaymentBundle\Enum;

enum PaymentContextType: string
{
    case ORDER = 'order';
    case SUBSCRIPTION = 'subscription';

    public function label(): string
    {
        return match($this) {
            self::ORDER => 'Pedido',
            self::SUBSCRIPTION => 'Assinatura',
        };
    }
}
