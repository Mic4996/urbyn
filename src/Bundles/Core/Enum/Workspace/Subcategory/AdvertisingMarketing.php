<?php

namespace App\Bundles\Core\Enum\Workspace\Subcategory;

use App\Bundles\Core\Enum\Workspace\CategoryType;
use App\Bundles\Core\Enum\Workspace\SubcategoryInterface;
use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;

#[AutoconfigureTag('app.subcategory_provider')]
class AdvertisingMarketing implements SubcategoryInterface
{
    public static function getCategory(): CategoryType
    {
        return CategoryType::ADVERTISING_MARKETING;
    }

    public static function getList(): array
    {
        return [
            'Agência de marketing',
            'Serviço de marketing na internet',
            'Agência de mídia social',
            'Agência de publicidade',
            'Serviço de telemarketing',
            'Agência de mídia',
        ];
    }
}