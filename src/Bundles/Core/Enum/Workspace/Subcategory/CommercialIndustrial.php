<?php

namespace App\Bundles\Core\Enum\Workspace\Subcategory;

use App\Bundles\Core\Enum\Workspace\CategoryType;
use App\Bundles\Core\Enum\Workspace\SubcategoryInterface;
use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;

#[AutoconfigureTag('app.subcategory_provider')]
class CommercialIndustrial implements SubcategoryInterface
{
    public static function getCategory(): CategoryType
    {
        return CategoryType::COMMERCIAL;
    }

    public static function getList(): array
    {
        return [
            'Armazém',
            'Fábrica',
            'Indústria',
            'Armazém de distribuição',
            'Centro de distribuição',
            'Indústria de alimentos e bebidas',
            'Indústria química',
            'Indústria farmacêutica',
            'Serviço ambiental',
            'Serviço de automação',
            'Fabricante',
            'Fornecedor',
            'Fornecedor de equipamentos comerciais',
            'Empresa de metal e aço',
            'Empresa de papel e celulose',
            'Empresa industrial',
            'Serviço de controle de inventário',
            'Empresa de serviços hoteleiros',
        ];
    }
}