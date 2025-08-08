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
}
