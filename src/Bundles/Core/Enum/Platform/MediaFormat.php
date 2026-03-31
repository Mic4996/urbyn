<?php

namespace App\Bundles\Core\Enum\Platform;

enum MediaFormat: string
{
    case SQUARE = 'square';
    case RECTANGLE = 'rectangle';
    case BANNER = 'banner';

    public function getLabel(): string
    {
        return match ($this) {
            self::SQUARE => 'Quadrado',
            self::RECTANGLE => 'Retangular',
            self::BANNER => 'Banner',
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

    public function isBanner(): bool
    {
        return $this === self::BANNER;
    }
}

