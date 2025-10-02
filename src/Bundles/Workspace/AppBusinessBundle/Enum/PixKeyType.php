<?php

namespace App\Bundles\Workspace\AppBusinessBundle\Enum;

enum PixKeyType: string
{
    case CNPJ = 'cnpj';
    case PHONE = 'phone';
    case EMAIL = 'email';
    case EVE = 'eve'; // Chave Aleatória

    public function getLabel(): string
    {
        return match($this) {
            self::CNPJ => 'CNPJ',
            self::PHONE => 'Telefone',
            self::EMAIL => 'E-mail',
            self::EVE => 'Chave Aleatória',
        };
    }
}