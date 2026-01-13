<?php

namespace App\Bundles\Core\Enum\Workspace\Subcategory;

use App\Bundles\Core\Enum\Workspace\LabelledEnumInterface;

enum CommercialIndustrialSubcategoryType: string implements LabelledEnumInterface
{

    // Armazém
    case ARMAZEM = 'armazem';
    // Fábrica
    case FABRICA = 'fabrica';
    // Indústria
    case INDUSTRIA = 'industria';
    // Armazém de distribuição
    case ARMAZEM_DISTRIBUICAO = 'armazem-distribuicao';
    // Centro de distribuição
    case CENTRO_DISTRIBUICAO = 'centro-distribuicao';
    // Indústria de alimentos e bebidas
    case INDUSTRIA_ALIMENTOS_BEBIDAS = 'industria-alimentos-bebidas';
    // Indústria química
    case INDUSTRIA_QUIMICA = 'industria-quimica';
    // Indústria farmacêutica
    case INDUSTRIA_FARMACEUTICA = 'industria-farmaceutica';

    // Serviço ambiental
    case SERVICO_AMBIENTAL = 'servico-ambiental';
    // Serviço de automação
    case SERVICO_AUTOMACAO = 'servico-automacao';
    // Fabricante
    case FABRICANTE = 'fabricante';
    // Fornecedor
    case FORNECEDOR = 'fornecedor';
    // Fornecedor de equipamentos comerciais
    case FORNECEDOR_EQUIPAMENTOS_COMERCIAIS = 'fornecedor-equipamentos-comerciais';
    // Empresa de metal e aço
    case EMPRESA_METAL_E_ACO = 'empresa-metal-e-aco';
    // Empresa de papel e celulose
    case EMPRESA_PAPEL_E_CELULOSE = 'empresa-papel-e-celulose';
    // Empresa industrial
    case EMPRESA_INDUSTRIAL = 'empresa-industrial';
    // Serviço de controle de invetario
    case SERVICO_CONTROLE_INVENTARIOS = 'servico-controle-inventario';
    // Empresa de serviços hoteleiros
    case EMPRESA_SERVIÇOS_HOTELEIROS = 'empresa-servicos-hoteleiros';

    
    public function getLabel(): string
    {
        return match($this) {
            self::ARMAZEM => 'Armazém',
            self::FABRICA => 'Fábrica',
            self::INDUSTRIA => 'Indústria',
            self::ARMAZEM_DISTRIBUICAO => 'Armazém de distribuição',
            self::CENTRO_DISTRIBUICAO => 'Centro de distribuição',
            self::INDUSTRIA_ALIMENTOS_BEBIDAS => 'Indústria de alimentos e bebidas',
            self::INDUSTRIA_QUIMICA => 'Indústria química',
            self::INDUSTRIA_FARMACEUTICA => 'Indústria farmacêutica',
            self::SERVICO_AMBIENTAL => 'Serviço ambiental',
            self::SERVICO_AUTOMACAO => 'Serviço de automação',
            self::FABRICANTE => 'Fabricante',
            self::FORNECEDOR => 'Fornecedor',
            self::FORNECEDOR_EQUIPAMENTOS_COMERCIAIS => 'Fornecedor de equipamentos comerciais',
            self::EMPRESA_METAL_E_ACO => 'Empresa de metal e aço',
            self::EMPRESA_PAPEL_E_CELULOSE => 'Empresa de papel e celulose',
            self::EMPRESA_INDUSTRIAL => 'Empresa industrial',
            self::SERVICO_CONTROLE_INVENTARIOS => 'Serviço de controle de inventário',
            self::EMPRESA_SERVIÇOS_HOTELEIROS => 'Empresa de serviços hoteleiros'
        };
    }
}