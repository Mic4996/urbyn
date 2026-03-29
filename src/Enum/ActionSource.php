<?php

namespace App\Enum;

use App\Entity\Abstracts\AbstractOrder;

enum ActionSource: string
{
    case CUSTOMER = 'customer';
    case SELLER = 'seller';
    case PAYMENT_GATEWAY = 'payment_gateway';
    case SYSTEM = 'system';


    public function label(?AbstractOrder $order = null): string
    {
        return match ($this) {
            self::CUSTOMER => $order?->getCustomerName() ?? 'Cliente',
            self::SELLER => $order?->getSeller()?->getName() ?? $order?->getSellerName() ?? 'Estabelecimento',
            self::PAYMENT_GATEWAY => 'Gateway de Pagamento',
            self::SYSTEM => 'Sistema',
        };
    }
}