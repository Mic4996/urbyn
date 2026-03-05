<?php

namespace App\Bundles\Core\Enum\Workspace\Subcategory;

use App\Bundles\Core\Enum\Workspace\CategoryType;
use App\Bundles\Core\Enum\Workspace\SubcategoryInterface;
use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;

#[AutoconfigureTag('app.subcategory_provider')]
class Entertainment implements SubcategoryInterface
{
    public static function getCategory(): CategoryType
    {
        return CategoryType::ENTERTAINMENT;
    }

    public static function getList(): array
    {
        return [
            'Cinema',
            'Teatro',
            'Casas de show',
            'Parques e aquáticos',
            'Museus e cultura',
            'Eventos e produções',
            'Artistas e bandas',
            'Boates e baladas',
            'Buffet infantil',
            'Espaço para eventos',
            'Locação de equipamentos',
            'Escola de artes',
            'Museu',
            'Centro de convenções',
            'Centro cultural',
            'Centro de eventos',
            'Centro de exposições',
            'Galeria de arte',
            'Parque de diversões',
        ];
    }
}