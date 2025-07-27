<?php

namespace App\Enum;

enum FundingType: string
{
    case CREDIT = 'credit';
    case DEBIT = 'debit';
    case PREPAID = 'prepaid';

    public function getLabel(): string
    {
        return match ($this) {
            self::CREDIT => 'Crédito',
            self::DEBIT => 'Débito',
            self::PREPAID => 'Pré-pago',
        };
    }
}