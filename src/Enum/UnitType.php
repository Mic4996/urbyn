<?php

namespace App\Enum;

enum UnitType: string
{
    case KILOGRAM = 'kilogram';
    case UNIT = 'unit';

    /**
     * Extrai o UnitType a partir de uma string (ex: "2,000 kg" ou "10un")
     */
    public static function extractFromDisplayString(string $value): ?self
    {
        $value = strtolower($value);

        // Procura por 'kg' ou 'kilogram'
        if (preg_match('/(kg|kilogram)/', $value)) {
            return self::KILOGRAM;
        }

        // Procura por 'un', 'unit' ou 'unidade'
        if (preg_match('/(un|unit|unidade)/', $value)) {
            return self::UNIT;
        }
        return null;
    }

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
