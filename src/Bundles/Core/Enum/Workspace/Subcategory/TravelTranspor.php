<?php

namespace App\Bundles\Core\Enum\Workspace\Subcategory;

use App\Bundles\Core\Enum\Workspace\CategoryType;
use App\Bundles\Core\Enum\Workspace\SubcategoryInterface;
use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;

#[AutoconfigureTag('app.subcategory_provider')]
class TravelTransport implements SubcategoryInterface
{
    public static function getCategory(): CategoryType
    {
        return CategoryType::TRAVEL_TRANSPORT;
    }

    public static function getList(): array
    {
        return [
            'Serviço de transporte',
            'Transporte de passageiros',
            'Transporte de carga',
            'Empresa de viagem',
            'Transporte de alimentos',
            'Serviço de viagem',
        ];
    }
}