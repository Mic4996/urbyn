<?php

namespace App\Bundles\Core\Enum\Workspace\Subcategory;

use App\Bundles\Core\Enum\Workspace\LabelledEnumInterface;

enum ConstructionProfessionalSubcategoryType: string implements LabelledEnumInterface
{
    case PAINTER = 'pintor';
    case PLASTERER = 'gesseiro';
    case BRICKLAYER = 'pedreiro';
    case ELECTRICIAN = 'eletricista';
    case PLUMBER = 'encanador';
    case TILER = 'azulejista';
    case CARPENTER = 'marceneiro';
    case MASON = 'construtor';
    case ROOFER = 'telhadista';

    public function getLabel(): string
    {
        return match($this) {
            self::PAINTER => 'Pintor',
            self::PLASTERER => 'Gesseiro',
            self::BRICKLAYER => 'Pedreiro',
            self::ELECTRICIAN => 'Eletricista',
            self::PLUMBER => 'Encanador',
            self::TILER => 'Azulejista',
            self::CARPENTER => 'Marceneiro',
            self::MASON => 'Construtor',
            self::ROOFER => 'Telhadista',
        };
    }
}
