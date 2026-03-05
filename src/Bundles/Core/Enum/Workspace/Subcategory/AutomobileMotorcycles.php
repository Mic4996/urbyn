<?php

namespace App\Bundles\Core\Enum\Workspace\Subcategory;

use App\Bundles\Core\Enum\Workspace\CategoryType;
use App\Bundles\Core\Enum\Workspace\SubcategoryInterface;
use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;

#[AutoconfigureTag('app.subcategory_provider')]
class AutomobileMotorcycles implements SubcategoryInterface
{
    public static function getCategory(): CategoryType
    {
        return CategoryType::AUTOMOBILE_MOTORCYCLE;
    }

    public static function getList(): array
    {
        return [
            'Venda de Carros',
            'Oficina Mecânica (Carros)',
            'Peças e Acessórios (Carros)',
            'Serviços Rápidos (Carros)',
            'Lojas de Produtos Automotivos',
            'Venda de Motos',
            'Oficina Mecânica (Motos)',
            'Peças e Acessórios (Motos)',
            'Serviços Rápidos (Motos)',
            'Lojas de Produtos para Motos',
        ];
    }
}