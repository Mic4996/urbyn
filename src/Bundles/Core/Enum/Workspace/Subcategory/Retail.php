<?php

namespace App\Bundles\Core\Enum\Workspace\Subcategory;

use App\Bundles\Core\Enum\Workspace\CategoryType;
use App\Bundles\Core\Enum\Workspace\SubcategoryInterface;
use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;

#[AutoconfigureTag('app.subcategory_provider')]
class Retail implements SubcategoryInterface
{
    public static function getCategory(): CategoryType
    {
        return CategoryType::RETAIL_STORE;
    }

    public static function getList(): array
    {
        return [
            'Loja de roupas e vestuário',
            'Loja de eletrônicos',
            'Loja de artigos para casa e jardim',
            'Loja de presentes',
            'Loja de celulares e acessórios',
            'Loja de produtos de beleza',
            'Loja de artesanato',
            'Loja de atacado e abastecimento',
            'Loja de artigos esportivos',
            'Loja de locação e fornecimento de artigos para festas',
            'Livraria',
            'Loja de brinquedos',
            'Loja de vidros e espelhos',
            'Empresa de varejo',
            'Loja de instrumentos musicais',
            'Loja de troféus e gravações',
            'Atacadista de colchões',
            'Hipermercado',
            'Supermercado',
            'Mercearia',
            'Farmácia',
            'Hortifrúti',
            'Loja de conveniência',
            'Papelaria',
            'Artigos para casa',
            'Material de construção',
            'Informática',
            'Floricultura',
            'Petshop',
            'Utilidades domésticas',
        ];
    }
}