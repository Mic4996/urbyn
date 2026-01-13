<?php

namespace App\Bundles\Core\Enum\Workspace\Subcategory;

use App\Bundles\Core\Enum\Workspace\LabelledEnumInterface;

enum RealEstateSubcategoryType: string implements LabelledEnumInterface
{
    case IMOVEIS_RESIDENCIAIS = 'imoveis-residenciais';
    case IMOVEIS_COMERCIAIS = 'imoveis-comerciais';
    case ALUGUEL = 'aluguel';
    case COMPRA_VENDA = 'compra-e-venda';
    case IMOVEIS_DE_TEMPORADA = 'imoveis-de-temporada';
    case IMOVEIS_RURAIS = 'imoveis-rurais';
    case CONDOMINIOS = 'condominios';
    case LANÇAMENTOS_IMOBILIARIOS = 'lancamentos-imobiliarios';
    case IMOBILIARIA = 'imobiliaria';
    case CORRETOR_AUTONOMO = 'corretor-autonomo';

    public function getLabel(): string
    {
        return match($this) {
            self::IMOVEIS_RESIDENCIAIS => 'Imóveis Residenciais',
            self::IMOVEIS_COMERCIAIS => 'Imóveis Comerciais',
            self::ALUGUEL => 'Aluguel',
            self::COMPRA_VENDA => 'Compra e Venda',
            self::IMOVEIS_DE_TEMPORADA => 'Imóveis de Temporada',
            self::IMOVEIS_RURAIS => 'Imóveis Rurais',
            self::CONDOMINIOS => 'Condomínios',
            self::LANÇAMENTOS_IMOBILIARIOS => 'Lançamentos Imobiliários',
            self::IMOBILIARIA => 'Imobiliária',
            self::CORRETOR_AUTONOMO => 'Corretor Autônomo',
        };
    }
}
