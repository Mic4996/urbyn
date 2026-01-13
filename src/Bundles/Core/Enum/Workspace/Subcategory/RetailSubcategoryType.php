<?php

namespace App\Bundles\Core\Enum\Workspace\Subcategory;

use App\Bundles\Core\Enum\Workspace\LabelledEnumInterface;

enum RetailSubcategoryType: string implements LabelledEnumInterface
{
    // Loja de roupas e vestuário
    case CLOTHING_STORE = 'roupas-e-vestuario';
    // Loja de eletrônicos
    case ELETRONICS_STORE = 'eletronicos';
    // Loja de artigos para casa e jardim
    case HOME_AND_GARDEN_STORE = 'artigos-para-casa-e-jardim';
    // Loja de presentes
    case GIFT_STORE = 'loja-de-presentes';
    // Loja de celulares e acessórios
    case CELL_PHONE_STORE = 'celulares-e-acessorios';
    // Loja de produtos de beleza
    case BEAUTY_STORE = 'produtos-de-beleza';
    // Loja de artezanato
    case CRAFT_STORE = 'artesanato';
    // Loja de atacado e abastecimento
    case WHOLESALE_STORE = 'atacado-e-abastecimento';
    // Loja de artigos esportivos
    case SPORTS_STORE = 'artigos-esportivos';
    // Loja de locação e fornecimento de artigos para festas
    case PARTY_SUPPLY_STORE = 'locacao-e-fornecimento-de-artigos-para-festas';
    // Livraria
    case BOOKSTORE = 'livraria';
    // Loja de brinquedos
    case TOY_STORE = 'brinquedos';
    // Loja de vidros e espelhos
    case GLASS_STORE = 'vidros-e-espelhos';
    // Empresa de varejo
    case RETAIL_COMPANY = 'empresa-de-varejo';
    // Loja de instrumentos musicais
    case MUSIC_STORE = 'instrumentos-musicais';
    // Loja de trofeus e gravações
    case TROPHY_STORE = 'trofeus-e-gravacoes';
    // Atacadista de colchões
    case MATTRESS_WHOLESALER = 'atacadista-de-colchoes';

    // Categorias populares
    case HIPERMERCADO = 'hipermercado';
    case SUPERMERCADO = 'supermercado';
    case MERCEARIA = 'mercearia';
    case FARMACIA = 'farmacia';
    case HORTIFRUTI = 'hortifruti';
    case LOJA_DE_CONVENIENCIA = 'loja-de-conveniencia';
    case PAPELARIA = 'papelaria';
    case ARTIGOS_PARA_CASA = 'artigos-para-casa';
    case MATERIAL_CONSTRUCAO = 'material-de-construcao';
    case INFORMATICA = 'informatica';
    case FLORICULTURA = 'floricultura';
    case PETSHOP = 'petshop';
    case UTILIDADES_DOMESTICAS = 'utilidades-domesticas';

    public function getLabel(): string
    {
        return match ($this) {
            self::CLOTHING_STORE => 'Loja de roupas e vestuário',
            self::ELETRONICS_STORE => 'Loja de eletrônicos',
            self::HOME_AND_GARDEN_STORE => 'Loja de artigos para casa e jardim',
            self::GIFT_STORE => 'Loja de presentes',
            self::CELL_PHONE_STORE => 'Loja de celulares e acessórios',
            self::BEAUTY_STORE => 'Loja de produtos de beleza',
            self::CRAFT_STORE => 'Loja de artesanato',
            self::WHOLESALE_STORE => 'Loja de atacado e abastecimento',
            self::SPORTS_STORE => 'Loja de artigos esportivos',
            self::PARTY_SUPPLY_STORE => 'Loja de locação e fornecimento de artigos para festas',
            self::BOOKSTORE => 'Livraria',
            self::TOY_STORE => 'Loja de brinquedos',
            self::GLASS_STORE => 'Loja de vidros e espelhos',
            self::RETAIL_COMPANY => 'Empresa de varejo',
            self::MUSIC_STORE => 'Loja de instrumentos musicais',
            self::TROPHY_STORE => 'Loja de troféus e gravações',
            self::MATTRESS_WHOLESALER => 'Atacadista de colchões',
            self::HIPERMERCADO => 'Hipermercado',
            self::SUPERMERCADO => 'Supermercado',
            self::MERCEARIA => 'Mercearia',
            self::FARMACIA => 'Farmácia',
            self::HORTIFRUTI => 'Hortifrúti',
            self::LOJA_DE_CONVENIENCIA => 'Loja de conveniência',
            self::PAPELARIA => 'Papelaria',
            self::ARTIGOS_PARA_CASA => 'Artigos para casa',
            self::MATERIAL_CONSTRUCAO => 'Material de construção',
            self::INFORMATICA => 'Informática',
            self::FLORICULTURA => 'Floricultura',
            self::PETSHOP => 'Petshop',
            self::UTILIDADES_DOMESTICAS => 'Utilidades domésticas',
        };
    }
}
