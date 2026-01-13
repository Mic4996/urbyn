<?php

namespace App\Bundles\Core\Enum\Workspace;

enum CategoryType: string
{
    case RETAIL_STORE = 'compras-e-varejo';
    case FOOD_AND_DRINK = 'alimentos-e-bebidas';
    case EDUCATION = 'educacao';
    case SPORTS = 'esportes-e-recreacao';
    case LOCAL_SERVICE = 'servico-local';
    case PROFESSIONAL_SERVICE = 'servico-profissional';
    case COMMERCIAL = 'comercial-e-industrial';
    case HOTEL = 'hotel-e-alojamento';
    case SCIENCE_TECHNOLOGY_ENGINEERING = 'ciencia-tecnologia-e-engenharia';
    case BEAUTY = 'beleza-cosmeticos-e-cuidados-pessoais';
    case ENTERTAINMENT = 'artes-e-entretenimento';
    case REAL_ESTATE = 'imovel';
    case TRAVEL_TRANSPORT = 'viagens-e-transporte';
    case ADVERTISING_MARKETING = 'publicidade-e-marketing';
    case MEDIA_COMPANY = 'empresa-de-midia';
    case AUTOMOBILE_MOTORCYCLE = 'automovel-e-motocicleta';
    case OTHER = 'outros';

    public function getLabel(): string
    {
        return match($this) {
            self::RETAIL_STORE => 'Compras e Varejo',
            self::FOOD_AND_DRINK => 'Alimentos e Bebidas',
            self::EDUCATION => 'Educação',
            self::SPORTS => 'Esportes e Recreação',
            self::LOCAL_SERVICE => 'Serviço Local',
            self::PROFESSIONAL_SERVICE => 'Serviço Profissional (Obras e Reparos)',
            self::COMMERCIAL => 'Comercial e Industrial',
            self::HOTEL => 'Hotel e Alojamento',
            self::SCIENCE_TECHNOLOGY_ENGINEERING => 'Ciência, Tecnologia e Engenharia',
            self::BEAUTY => 'Beleza, Cosméticos e Cuidados Pessoais',
            self::ENTERTAINMENT => 'Artes e Entretenimento',
            self::REAL_ESTATE => 'Imóvel',
            self::TRAVEL_TRANSPORT => 'Viagens e Transporte',
            self::ADVERTISING_MARKETING => 'Publicidade e Marketing',
            self::MEDIA_COMPANY => 'Empresa de Mídia/Noticias',
            self::AUTOMOBILE_MOTORCYCLE => 'Automóvel e Motocicleta',
            self::OTHER => 'Outros',
        };
    }

    public function getIconSvg(): string
    {
        return match($this) {
            self::RETAIL_STORE => '/assets/app-icons/svg/shopping-bag.svg',
            self::FOOD_AND_DRINK => '/assets/app-icons/svg/hamburger-soda.svg',
            self::EDUCATION => '/assets/app-icons/svg/graduation-cap.svg',
            self::SPORTS => '/assets/app-icons/svg/gym.svg',
            self::LOCAL_SERVICE => '/assets/app-icons/svg/briefcase.svg',
            self::PROFESSIONAL_SERVICE => '/assets/app-icons/svg/construction-helmet.svg',
            self::COMMERCIAL => '/assets/app-icons/svg/tools.svg',
            self::HOTEL => '/assets/app-icons/svg/bed.svg',
            self::SCIENCE_TECHNOLOGY_ENGINEERING => '/assets/app-icons/svg/laptop.svg',
            self::BEAUTY => '/assets/app-icons/svg/mirror.svg',
            self::ENTERTAINMENT => '/assets/app-icons/svg/theater-masks.svg',
            self::REAL_ESTATE => '/assets/app-icons/svg/house-building.svg',
            self::TRAVEL_TRANSPORT => '/assets/app-icons/svg/plane-alt.svg',
            self::ADVERTISING_MARKETING => '/assets/app-icons/svg/bullhorn.svg',
            self::MEDIA_COMPANY => '/assets/app-icons/svg/newspaper.svg',
            self::AUTOMOBILE_MOTORCYCLE => '/assets/app-icons/svg/car-alt.svg',
            self::OTHER => '/assets/app-icons/svg/plus.svg',
        };
    }

    /**
     * Obtem uma lista de categorias principais para o filtro de busca.
     *
     * @return array<string, string> Lista de categorias principais.
     */
    public static function getMainCategories(): array
    {
        return [
            self::RETAIL_STORE,
            self::FOOD_AND_DRINK,
            self::SPORTS,
            self::LOCAL_SERVICE,
            self::PROFESSIONAL_SERVICE,
            self::HOTEL,
            self::AUTOMOBILE_MOTORCYCLE,
        ];
    }


    public static function fromSlug(string $slug): ?self
    {
        return self::tryFrom($slug);
    }
}
