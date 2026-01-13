<?php

namespace App\Bundles\Core\Enum\Workspace\Subcategory;

use App\Bundles\Core\Enum\Workspace\LabelledEnumInterface;

enum LocalServiceSubcategoryType: string implements LabelledEnumInterface
{
    // Serviço comercial
    case SERVICO_COMERCIAL = 'servico-comercial';
    // Promotor(a) de eventos
    case PROMOTOR_DE_EVENTOS = 'promotor-de-eventos';
    // Serviço de segurança
    case SERVICO_SEGURANCA = 'servico-seguranca';
    // Serviço de impressão
    case SERVICO_IMPRESSAO = 'servico-impressao';
    // Fotografia e videografia
    case FOTOGRAFIA_E_VIDEOGRAFIA = 'fotografia-e-videografia';
    // Serviço de conserto de computadores
    case SERVICO_CONSERTO_COMPUTADORES = 'servico-conserto-computadores';
    // Reforma residencial
    case REFORMA_RESIDENCIAL = 'reforma-residencial';
    // Lavanderia
    case LAVANDERIA = 'lavanderia';
    // Serviço de escrita 
    case SERVICO_ESCRITA = 'servico-escrita';
    // Cibercafé
    case CIBERCAFE = 'cibercafe';
    //  Florista 
    case FLORISTA = 'florista';
    // Fornecedor de agua engarrafada
    case FORNECEDOR_AGUA_ENGARRAFADA = 'fornecedor-agua-engarrafada';
    // Serviço de costura e alterações
    case SERVICO_COSTURA_E_ALTERACOES = 'servico-costura-e-alteracoes';
    // Lavagem a seco
    case LAVAGEM_A_SECO = 'lavagem-a-seco';
    // Consultor de carreira
    case CONSULTOR_DE_CARREIRA = 'consultor-de-carreira';
    // Chaveiro
    case CHAVEIRO = 'chaveiro';
    // Sapataria
    case SAPATARIA = 'sapataria';
    // Serviço de reparo de bicicletas
    case SERVICO_REPARO_BICICLETAS = 'servico-reparo-bicicletas';
    
    case JARDINAGEM = 'jardinagem';
    case DEDETIZACAO = 'dedetizacao';
    case TRANSPORTE_E_MUDANCA = 'transporte-e-mudanca';
    case SEGURANCA = 'seguranca';
    case SERVICOS_DE_TELECOMUNICACAO = 'servicos-de-telecomunicacao';
    case SERVICOS_DE_TI = 'servicos-de-ti';

    public function getLabel(): string
    {
        return match($this) {
            self::SERVICO_COMERCIAL => 'Serviço comercial',
            self::PROMOTOR_DE_EVENTOS => 'Promotor(a) de eventos',
            self::SERVICO_SEGURANCA => 'Serviço de segurança',
            self::SERVICO_IMPRESSAO => 'Serviço de impressão',
            self::FOTOGRAFIA_E_VIDEOGRAFIA => 'Fotografia e videografia',
            self::SERVICO_CONSERTO_COMPUTADORES => 'Serviço de conserto de computadores',
            self::REFORMA_RESIDENCIAL => 'Reforma residencial',
            self::LAVANDERIA => 'Lavanderia',
            self::SERVICO_ESCRITA => 'Serviço de escrita',
            self::CIBERCAFE => 'Cibercafé',
            self::FLORISTA => 'Florista',
            self::FORNECEDOR_AGUA_ENGARRAFADA => 'Fornecedor de agua engarrafada',
            self::SERVICO_COSTURA_E_ALTERACOES => 'Serviço de costura e alterações',
            self::LAVAGEM_A_SECO => 'Lavagem a seco',
            self::CONSULTOR_DE_CARREIRA => 'Consultor de carreira',
            self::CHAVEIRO => 'Chaveiro',
            self::SAPATARIA => 'Sapataria',
            self::SERVICO_REPARO_BICICLETAS => 'Serviço de reparo de bicicletas',
            self::JARDINAGEM => 'Jardinagem',
            self::DEDETIZACAO => 'Dedetização',
            self::TRANSPORTE_E_MUDANCA => 'Transporte e mudança',
            self::SEGURANCA => 'Segurança',
            self::SERVICOS_DE_TELECOMUNICACAO => 'Serviços de telecomunicação',
            self::SERVICOS_DE_TI => 'Serviços de TI',
        };
    }
}
