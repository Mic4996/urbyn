<?php

namespace App\Bundles\Core\Enum\Workspace\Subcategory;

use App\Bundles\Core\Enum\Workspace\CategoryType;
use App\Bundles\Core\Enum\Workspace\SubcategoryInterface;
use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;

#[AutoconfigureTag('app.subcategory_provider')]
class RealEstate implements SubcategoryInterface
{
    public static function getCategory(): CategoryType
    {
        return CategoryType::REAL_ESTATE;
    }

    public static function getList(): array
    {
        return [
            'Imóveis Residenciais',
            'Imóveis Comerciais',
            'Aluguel',
            'Compra e Venda',
            'Imóveis de Temporada',
            'Imóveis Rurais',
            'Condomínios',
            'Lançamentos Imobiliários',
            'Imobiliária',
            'Corretor Autônomo',
        ];
    }
}