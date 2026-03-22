<?php

namespace App\Bundles\Core\Enum\Workspace\Subcategory;

use App\Bundles\Core\Enum\Workspace\CategoryType;
use App\Bundles\Core\Enum\Workspace\SubcategoryInterface;
use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;

#[AutoconfigureTag('app.subcategory_provider')]
class FoodAndDrink implements SubcategoryInterface
{
    public static function getCategory(): CategoryType
    {
        return CategoryType::FOOD_AND_DRINK;
    }

    public static function getList(): array
    {
        return [
            'Restaurante',
            'Doceria',
            'Mercearia',
            'Lanchonete',
            'Padaria',
            'Loja de conveniência',
            'Serviço de entrega de comida',
            'Cafeteria',
            'Açougue',
            'Abatedouro',
            'Empresa de água engarrafada',
            'Barraca de comida',
            'Serviço de buffet',
            'Atacadista de alimentos',
            'Distribuidora de bebidas',
            'Distribuidor de serviços de alimentos',
            'Comida saudável',
            'Comida congelada',
            'Alimentos naturais',
            'Empório',
            'Pizzaria',
            'Hamburgueria',
            'Sorveteria',
            'Pastelaria',
        ];
    }
}