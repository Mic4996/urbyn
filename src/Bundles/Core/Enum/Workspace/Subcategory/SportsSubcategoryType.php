<?php

namespace App\Bundles\Core\Enum\Workspace\Subcategory;

use App\Bundles\Core\Enum\Workspace\LabelledEnumInterface;

enum SportsSubcategoryType: string implements LabelledEnumInterface
{
    // Local de esportes e recreação
    case LOCAL_DE_ESPORTES_E_RECREACAO = 'local-de-esportes-e-recreacao';
    // Instrutor de esportes e ginástica
    case INSTRUTOR_DE_ESPORTES_E_GINASTICA = 'instrutor-de-esportes-e-ginastica';

    // Academia
    case ACADEMIA = 'academia';
    // Personal Trainer
    case PERSONAL_TRAINER = 'personal-trainer';
    // Centro de CrossFit
    case CENTRO_CROSSFIT = 'centro-crossfit';
    // clinica de Pilates
    case CLINICA_PILATES = 'clinica-pilates';
    // Estúdio de Yoga
    case ESTUDIO_YOGA = 'estudio-yoga';
    // Artes Marciais
    case ARTES_MARCIAIS = 'artes-marciais';
    // Escola de Natação
    case ESCOLA_NATACAO = 'escola-natacao';
    // Escola de Futebol
    case ESCOLA_FUTEBOL = 'escola-de-futebol';
    // Escola de Dança
    case ESCOLA_DANCA = 'escola-de-danca';
    case CICLISMO = 'ciclismo';
    case CORRIDA = 'corrida';
    case TENIS = 'tenis';
    case ESCALADA = 'escalada';
    case CENTRO_ESPORTIVO = 'centro-esportivo';

    public function getLabel(): string
    {
        return match($this) {
            self::LOCAL_DE_ESPORTES_E_RECREACAO => 'Local de esportes e recreação',
            self::INSTRUTOR_DE_ESPORTES_E_GINASTICA => 'Instrutor de esportes e ginástica',
            self::ACADEMIA => 'Academia',
            self::PERSONAL_TRAINER => 'Personal Trainer',
            self::CENTRO_CROSSFIT => 'Centro de CrossFit',
            self::CLINICA_PILATES => 'Clinica de Pilates',
            self::ESTUDIO_YOGA => 'Estúdio de Yoga',
            self::ARTES_MARCIAIS => 'Artes Marciais',
            self::ESCOLA_NATACAO => 'Escola de Natação',
            self::ESCOLA_FUTEBOL => 'Escola de Futebol',
            self::ESCOLA_DANCA => 'Escola de Dança',
            self::CICLISMO => 'Ciclismo',
            self::CORRIDA => 'Corrida',
            self::TENIS => 'Tênis',
            self::ESCALADA => 'Escalada',
            self::CENTRO_ESPORTIVO => 'Centro esportivo'
        };
    }
}
