<?php

namespace App\Bundles\Core\Enum\Workspace\Subcategory;

use App\Bundles\Core\Enum\Workspace\LabelledEnumInterface;

enum HotelAccommodationSubcategoryType: string implements LabelledEnumInterface
{
    // Hotel
    case HOTEL = 'hotel';
    // Pousada
    case POUSADA = 'pousada';
    // Albergue
    case ALBERGUE = 'albergue';
    // Resort
    case RESORT = 'resort';
    // Motel
    case MOTEL = 'motel';
    // Apart-hotel
    case APART_HOTEL = 'apart-hotel';
    // Hotel fazenda
    case HOTEL_FAZENDA = 'hotel-fazenda';
    // Hotel boutique
    case HOTEL_BOUTIQUE = 'hotel-boutique';
    // Hotel de luxo
    case HOTEL_DE_LUXO = 'hotel-de-luxo';
    // Hotel econômico
    case HOTEL_ECONOMICO = 'hotel-economico';
    // Aluguel de casa de férias
    case ALUGUEL_CASA_FERIAS = 'aluguel-casa-ferias';
    // Hospedagem com café da manhã
    case HOSPEDAGEM_CAFE_DA_MANHA = 'hospedagem-cafe-da-manha';
    // Hotel para animais de estimação
    case HOTEL_ANIMAIS_ESTIMACAO = 'hotel-animais-estimacao';
    // Hotel para eventos
    case HOTEL_EVENTOS = 'hotel-eventos';


    public function getLabel(): string
    {
        return match ($this) {
            self::HOTEL => 'Hotel',
            self::POUSADA => 'Pousada',
            self::ALBERGUE => 'Albergue',
            self::RESORT => 'Resort',
            self::MOTEL => 'Motel',
            self::APART_HOTEL => 'Apart-hotel',
            self::HOTEL_FAZENDA => 'Hotel fazenda',
            self::HOTEL_BOUTIQUE => 'Hotel boutique',
            self::HOTEL_DE_LUXO => 'Hotel de luxo',
            self::HOTEL_ECONOMICO => 'Hotel econômico',
            self::ALUGUEL_CASA_FERIAS => 'Aluguel de casa de férias',
            self::HOSPEDAGEM_CAFE_DA_MANHA => 'Hospedagem com café da manhã',
            self::HOTEL_ANIMAIS_ESTIMACAO => 'Hotel para animais de estimação',
            self::HOTEL_EVENTOS => 'Hotel para eventos',
        };
    }

}