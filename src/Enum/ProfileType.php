<?php

namespace App\Enum;

enum ProfileType: string
{
    case COMMERCIAL = 'commercial';
    case AFFILIATE = 'affiliate';

    public function getName(): string
    {
        return match ($this) {
            self::COMMERCIAL => 'Comercial',
            self::AFFILIATE => 'Afiliado',
        };
    }

    public function isCommercial(): bool
    {
        return $this === self::COMMERCIAL;
    }

    public function isAffiliate(): bool
    {
        return $this === self::AFFILIATE;
    }
}