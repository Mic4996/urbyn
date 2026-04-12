<?php

namespace App\Enum;

enum FavoriteTargetType: string
{
    case PROFILE = 'profile';
    case PRODUCT = 'product';
    case EVENT   = 'event';
    
    /**
     * Helper para retornar todos os valores se necessário
     */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }

    //is profile
    public function isProfile(): bool
    {
        return $this === self::PROFILE;
    }

    //is product
    public function isProduct(): bool
    {
        return $this === self::PRODUCT;
    }

    //is event
    public function isEvent(): bool
    {
        return $this === self::EVENT;
    }
}