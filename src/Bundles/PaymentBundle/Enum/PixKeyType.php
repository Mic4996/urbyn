<?php

namespace App\Bundles\PaymentBundle\Enum;

enum PixKeyType: string
{
    //case CPF = 'cpf';
    case CNPJ = 'cnpj';
    case PHONE = 'phone';
    case EMAIL = 'email';
    //case EVE = 'eve'; // Chave Aleatória

    public function getLabel(): string
    {
        return match($this) {
            //self::CPF => 'CPF',
            self::CNPJ => 'CNPJ',
            self::PHONE => 'Telefone',
            self::EMAIL => 'E-mail',
            //self::EVE => 'Chave Aleatória',
        };
    }
}