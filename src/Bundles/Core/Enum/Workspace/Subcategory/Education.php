<?php

namespace App\Bundles\Core\Enum\Workspace\Subcategory;

use App\Bundles\Core\Enum\Workspace\CategoryType;
use App\Bundles\Core\Enum\Workspace\SubcategoryInterface;
use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;

#[AutoconfigureTag('app.subcategory_provider')]
class Education implements SubcategoryInterface
{
    public static function getCategory(): CategoryType
    {
        return CategoryType::EDUCATION;
    }

    public static function getList(): array
    {
        return [
            'Escola',
            'Faculdade e universidade',
            'Tutor professor',
            'Consultor educacional',
            'Escola especializada',
            'Educação infantil',
            'Ensino fundamental',
            'Ensino médio',
            'Ensino superior',
            'Pós-graduação',
            'Idiomas',
            'Reforço escolar',
            'Cursos técnicos',
            'Cursos livres',
            'Pré-vestibular',
            'Educação de jovens e adultos (EJA)',
            'Ensino a distância (EAD)',
            'Formação profissional',
        ];
    }
}