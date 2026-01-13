<?php

namespace App\Bundles\Core\Enum\Workspace\Subcategory;

use App\Bundles\Core\Enum\Workspace\LabelledEnumInterface;

enum EducationSubcategoryType: string implements LabelledEnumInterface
{
    // Escola
    case ESCOLA = 'escola';
    // Faculdade e universidade
    case FACULDADE_UNIVERSIDADE = 'faculdade-e-universidade';
    // Tutor professor
    case TUTOR_PROFESSOR = 'tutor-professor';
    // Consultor educacional
    case CONSULTOR_EDUCACIONAL = 'consultor-educacional';
    // Escola especializada
    case ESCOLA_ESPECIALIZADA = 'escola-especializada';


    case EDUCACAO_INFANTIL = 'educacao-infantil';
    case ENSINO_FUNDAMENTAL = 'ensino-fundamental';
    case ENSINO_MEDIO = 'ensino-medio';
    case ENSINO_SUPERIOR = 'ensino-superior';
    case POS_GRADUACAO = 'pos-graduacao';
    case IDIOMAS = 'idiomas';
    case REFORCO_ESCOLAR = 'reforco-escolar';
    case CURSOS_TECNICOS = 'cursos-tecnicos';
    case CURSOS_LIVRES = 'cursos-livres';
    case PRE_VESTIBULAR = 'pre-vestibular';
    case EJA = 'educacao-de-jovens-e-adultos';
    case ENSINO_A_DISTANCIA = 'ensino-a-distancia';
    case FORMACAO_PROFISSIONAL = 'formacao-profissional';

    public function getLabel(): string
    {
        return match($this) {
            self::ESCOLA => 'Escola',
            self::FACULDADE_UNIVERSIDADE => 'Faculdade e universidade',
            self::TUTOR_PROFESSOR => 'Tutor professor',
            self::CONSULTOR_EDUCACIONAL => 'Consultor educacional',
            self::ESCOLA_ESPECIALIZADA => 'Escola especializada',
            self::EDUCACAO_INFANTIL => 'Educação infantil',
            self::ENSINO_FUNDAMENTAL => 'Ensino fundamental',
            self::ENSINO_MEDIO => 'Ensino médio',
            self::ENSINO_SUPERIOR => 'Ensino superior',
            self::POS_GRADUACAO => 'Pós-graduação',
            self::IDIOMAS => 'Idiomas',
            self::REFORCO_ESCOLAR => 'Reforço escolar',
            self::CURSOS_TECNICOS => 'Cursos técnicos',
            self::CURSOS_LIVRES => 'Cursos livres',
            self::PRE_VESTIBULAR => 'Pré-vestibular',
            self::EJA => 'Educação de jovens e adultos (EJA)',
            self::ENSINO_A_DISTANCIA => 'Ensino a distância (EAD)',
            self::FORMACAO_PROFISSIONAL => 'Formação profissional',

        };
    }
}
