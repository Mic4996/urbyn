<?php

namespace App\Bundles\Core\Enum\Workspace\Subcategory;

use App\Bundles\Core\Enum\Workspace\LabelledEnumInterface;

enum TravelTransportSubcategoryType: string implements LabelledEnumInterface
{
    // Serviço de transporte
    case TRANSPORT_SERVICE = 'servico-de-transporte';
    // Transporte de passageiros
    case PASSENGER_TRANSPORT = 'transporte-de-passageiros';
    // Transporte de carga
    case CARGO_TRANSPORT = 'transporte-de-carga';
    // Empresa de viagem
    case TRAVEL_COMPANY = 'empresa-de-viagem';
    // Transporte de alimentos
    case FOOD_TRANSPORT = 'transporte-de-alimentos';
    // Serviço de viagem
    case TRAVEL_SERVICE = 'servico-de-viagem';

    public function getLabel(): string
    {
        return match($this) {
            self::TRANSPORT_SERVICE => 'Serviço de transporte',
            self::PASSENGER_TRANSPORT => 'Transporte de passageiros',
            self::CARGO_TRANSPORT => 'Transporte de carga',
            self::TRAVEL_COMPANY => 'Empresa de viagem',
            self::FOOD_TRANSPORT => 'Transporte de alimentos',
            self::TRAVEL_SERVICE => 'Serviço de viagem',
        };
    }
}