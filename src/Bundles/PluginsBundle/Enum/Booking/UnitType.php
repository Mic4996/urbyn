<?php

namespace App\Bundles\PluginsBundle\Enum\Booking;

enum UnitType: string
{
    case KILOGRAM = 'kilogram';
    case UNIT = 'unit';

    public function getTranslatedName(): string
    {
        return match ($this) {
            self::KILOGRAM => 'Quilograma (kg)',
            self::UNIT => 'Unidade (un)',
        };
    }

    public function getLabel(): string
    {
        return match ($this) {
            self::KILOGRAM => 'KG',
            self::UNIT => 'UN',
        };
    }

    public function isUnit(): bool
    {
        return $this === self::UNIT;
    }

    public function isKilogram(): bool
    {
        return $this === self::KILOGRAM;
    }
}
