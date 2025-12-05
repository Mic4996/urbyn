<?php

namespace App\Bundles\PaymentBundle\Enum;

use App\Enum\UserRole;

enum PlanProfileType: string
{
    case COMMERCIAL = 'commercial';
    case AFFILIATE = 'affiliate';

    /**
     * Retorna o nome legível para o tipo de perfil.
     *
     * @return string
     */
    public function getName(): string
    {
        return match ($this) {
            self::COMMERCIAL => 'Comercial',
            self::AFFILIATE => 'Afiliado',
        };
    }

    public static function values(): array
    {
        return array_map(fn(self $type) => $type->value, self::cases());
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
            self::COMMERCIAL => UserRole::COMMERCIAL_MANAGER
        };
    }
}
