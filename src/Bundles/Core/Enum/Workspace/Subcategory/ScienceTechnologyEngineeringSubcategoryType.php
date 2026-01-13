<?php

namespace App\Bundles\Core\Enum\Workspace\Subcategory;

use App\Bundles\Core\Enum\Workspace\LabelledEnumInterface;

enum ScienceTechnologyEngineeringSubcategoryType: string implements LabelledEnumInterface
{
    // Empresa de tecnologia da informação
    case EMPRESA_TECNOLOGIA_DA_INFORMACAO = 'empresa-tecnologia-da-informacao';
    // Empresa de energia solar
    case EMPRESA_ENERGIA_SOLAR = 'empresa-energia-solar';
    // Serviço de engenharia
    case SERVICO_ENGENHARIA = 'servico-engenharia';
    // Empresa quimica
    case EMPRESA_QUIMICA = 'empresa-quimica';
    // Empresa de energia
    case EMPRESA_ENERGIA = 'empresa-energia';
    // Empresa de telecomunicações
    case EMPRESA_TELECOMUNICACOES = 'empresa-telecomunicacoes';
    // Agrimensor 
    case AGRIMENSOR = 'agrimensor';
    
    public function getLabel(): string
    {
        return match($this) {
            self::EMPRESA_TECNOLOGIA_DA_INFORMACAO => 'Empresa de tecnologia da informação',
            self::EMPRESA_ENERGIA_SOLAR => 'Empresa de energia solar',
            self::SERVICO_ENGENHARIA => 'Serviço de engenharia',
            self::EMPRESA_QUIMICA => 'Empresa quimica',
            self::EMPRESA_ENERGIA => 'Empresa de energia',
            self::EMPRESA_TELECOMUNICACOES => 'Empresa de telecomunicações',
            self::AGRIMENSOR => 'Agrimensor',
        };
    }

}