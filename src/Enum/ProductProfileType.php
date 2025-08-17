<?php

namespace App\Enum;

enum ProductProfileType: string
{
    case BUSINESS = 'business';
    case AFFILIATE = 'affiliate';

    /**
     * Retorna o nome legível para o tipo de perfil.
     *
     * @return string
     */
    public function getName(): string
    {
        return match ($this) {
            self::BUSINESS => 'Comercial',
            self::AFFILIATE => 'Afiliado',
        };
    }

    /**
     * Retorna o nome da role que gerencia o plano.
     *
     * @return UserRole
     */
    public function getRole(): UserRole
    {
        return match($this) {
            self::AFFILIATE => UserRole::AFFILIATE,
            self::BUSINESS => UserRole::BUSINESS_MANAGER
        };
    }
}
