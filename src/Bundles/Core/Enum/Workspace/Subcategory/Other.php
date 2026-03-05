<?php

namespace App\Bundles\Core\Enum\Workspace\Subcategory;

use App\Bundles\Core\Enum\Workspace\CategoryType;
use App\Bundles\Core\Enum\Workspace\SubcategoryInterface;
use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;

#[AutoconfigureTag('app.subcategory_provider')]
class Other implements SubcategoryInterface
{
    public static function getCategory(): CategoryType
    {
        return CategoryType::OTHER;
    }

    public static function getList(): array
    {
        return [
            'Loja Virtual',
            'Multi Negócios',
            'Freelancer',
            'Consultoria',
            'Representante Comercial',
            'Serviço Personalizado',
            'Coworking',
            'Associação ou Entidade',
            'Organização sem fins lucrativos',
            'Startup',
            'Grupo de Investimento',
            'Franquia',
            'Empresa de Logística',
            'Gestão de Propriedades',
        ];
    }
}