<?php

namespace App\Bundles\Core\Enum\Workspace\Subcategory;

use App\Bundles\Core\Enum\Workspace\CategoryType;
use App\Bundles\Core\Enum\Workspace\SubcategoryInterface;
use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;

#[AutoconfigureTag('app.subcategory_provider')]
class Beauty implements SubcategoryInterface
{
    public static function getCategory(): CategoryType
    {
        return CategoryType::BEAUTY;
    }

    public static function getList(): array
    {
        return [
            'Salão de beleza',
            'Barbearia',
            'Serviços de cuidados com os pés',
            'Serviços de cuidados com as mãos',
            'Design de sobrancelha',
            'Depilação',
            'Maquiagem',
            'Estética corporal',
            'Estética facial',
            'Bronzeamento',
            'SPA',
            'Manicure e pedicure',
            'Micropigmentação',
        ];
    }
}