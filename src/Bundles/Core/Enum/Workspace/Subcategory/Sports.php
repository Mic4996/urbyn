<?php

namespace App\Bundles\Core\Enum\Workspace\Subcategory;

use App\Bundles\Core\Enum\Workspace\CategoryType;
use App\Bundles\Core\Enum\Workspace\SubcategoryInterface;
use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;

#[AutoconfigureTag('app.subcategory_provider')]
class Sports implements SubcategoryInterface
{
    public static function getCategory(): CategoryType
    {
        return CategoryType::SPORTS;
    }

    public static function getList(): array
    {
        return [
            'Local de esportes e recreação',
            'Instrutor de esportes e ginástica',
            'Academia',
            'Personal Trainer',
            'Centro de CrossFit',
            'Clínica de Pilates',
            'Estúdio de Yoga',
            'Artes Marciais',
            'Escola de Natação',
            'Escola de Futebol',
            'Escola de Dança',
            'Ciclismo',
            'Corrida',
            'Tênis',
            'Escalada',
            'Centro esportivo',
        ];
    }
}