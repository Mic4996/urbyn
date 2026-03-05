<?php

namespace App\Bundles\Core\Enum\Workspace\Subcategory;

use App\Bundles\Core\Enum\Workspace\CategoryType;
use App\Bundles\Core\Enum\Workspace\SubcategoryInterface;
use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;

#[AutoconfigureTag('app.subcategory_provider')]
class HotelAccommodation implements SubcategoryInterface
{
    public static function getCategory(): CategoryType
    {
        return CategoryType::HOTEL;
    }

    public static function getList(): array
    {
        return [
            'Hotel',
            'Pousada',
            'Albergue',
            'Resort',
            'Motel',
            'Apart-hotel',
            'Hotel fazenda',
            'Hotel boutique',
            'Hotel de luxo',
            'Hotel econômico',
            'Aluguel de casa de férias',
            'Hospedagem com café da manhã',
            'Hotel para animais de estimação',
            'Hotel para eventos',
        ];
    }
}