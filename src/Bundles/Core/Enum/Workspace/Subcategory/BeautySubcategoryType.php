<?php

namespace App\Bundles\Core\Enum\Workspace\Subcategory;

use App\Bundles\Core\Enum\Workspace\LabelledEnumInterface;

enum BeautySubcategoryType: string implements LabelledEnumInterface
{
    // Salão de beleza
    case SALAO_BELEZA = 'salao-de-beleza';
    // Barbearia
    case BARBEARIA = 'barbearia';
    // Serviçoes de cuidados com os pés´
    case SERVICO_CUIDADOS_PES = 'servicos-de-cuidados-com-os-pes';
    // Serviçoes de cuidados com as mãos
    case SERVICO_CUIDADOS_MAOS = 'servicos-de-cuidados-com-as-maos';
    // Design de sobrancelha
    case DESIGN_SOBRANCELHA = 'design-de-sobrancelha';
    // Depilação
    case DEPILACAO = 'depilacao';
    // Maquiagem
    case MAQUIAGEM = 'maquiagem';
    // Estética corporal
    case ESTETICA_CORPORAL = 'estetica-corporal';
    // Estética facial
    case ESTETICA_FACIAL = 'estetica-facial';
    // Bronzeamento
    case BRONZEAMENTO = 'bronzeamento';
    // SPA
    case SPA = 'spa';
    // Manicure e pedicure
    case MANICURE_PEDICURE = 'manicure-e-pedicure';
    // Micropigmentação
    case MICROPIGMENTACAO = 'micropigmentacao';
    
    public function getLabel(): string
    {
        return match($this) {
            self::SALAO_BELEZA => 'Salão de beleza',
            self::BARBEARIA => 'Barbearia',
            self::SERVICO_CUIDADOS_PES => 'Serviçoes de cuidados com os pés',
            self::SERVICO_CUIDADOS_MAOS => 'Serviçoes de cuidados com as mãos',
            self::DESIGN_SOBRANCELHA => 'Design de sobrancelha',
            self::DEPILACAO => 'Depilação',
            self::MAQUIAGEM => 'Maquiagem',
            self::ESTETICA_CORPORAL => 'Estética corporal',
            self::ESTETICA_FACIAL => 'Estética facial',
            self::BRONZEAMENTO => 'Bronzeamento',
            self::SPA => 'SPA',
            self::MANICURE_PEDICURE => 'Manicure e pedicure',
            self::MICROPIGMENTACAO => 'Micropigmentação',
        };
    }
}
