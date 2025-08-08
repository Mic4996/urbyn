<?php

namespace App\Bundles\Workspace\AppBusinessBundle\Enum;

enum LogoType: string
{
    case SQUARE = 'square';
    case RECTANGLE = 'rectangle';

    public function getLabel(): string
    {
        return match ($this) {
            self::SQUARE => 'Quadrado',
            self::RECTANGLE => 'Retangular',
        };
    }

    public function isSquare(): bool
    {
        return $this === self::SQUARE;
    }

    public function isRectangle(): bool
    {
        return $this === self::RECTANGLE;
    }
}

