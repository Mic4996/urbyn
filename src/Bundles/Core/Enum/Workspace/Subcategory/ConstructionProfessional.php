<?php

namespace App\Bundles\Core\Enum\Workspace\Subcategory;

use App\Bundles\Core\Enum\Workspace\CategoryType;
use App\Bundles\Core\Enum\Workspace\SubcategoryInterface;
use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;

#[AutoconfigureTag('app.subcategory_provider')]
class ConstructionProfessional implements SubcategoryInterface
{
    public static function getCategory(): CategoryType
    {
        return CategoryType::PROFESSIONAL_SERVICE;
    }

    public static function getList(): array
    {
        return [
            'Pintor',
            'Gesseiro',
            'Pedreiro',
            'Eletricista',
            'Encanador',
            'Azulejista',
            'Marceneiro',
            'Construtor',
            'Telhadista',
        ];
    }
}