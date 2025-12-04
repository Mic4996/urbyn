<?php

namespace App\Bundles\PaymentBundle\Enum;

enum EntitlementType: string
{
    case BOOLEAN = 'boolean';
    case LIMIT = 'limit';
    case ACCESS = 'access';
    case UNDEFINED = 'undefined';

    public function label(): string
    {
        return match ($this) {
            self::BOOLEAN => 'Ativação simples',
            self::LIMIT => 'Limite de uso',
            self::ACCESS => 'Acesso a módulo/feature',
            self::UNDEFINED => 'Indefinido',
        };
    }
}
