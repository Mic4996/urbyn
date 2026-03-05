<?php

namespace App\Bundles\Core\Enum\Workspace\Subcategory;

use App\Bundles\Core\Enum\Workspace\CategoryType;
use App\Bundles\Core\Enum\Workspace\SubcategoryInterface;
use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;

#[AutoconfigureTag('app.subcategory_provider')]
class ScienceTechnologyEngineering implements SubcategoryInterface
{
    public static function getCategory(): CategoryType
    {
        return CategoryType::SCIENCE_TECHNOLOGY_ENGINEERING;
    }

    public static function getList(): array
    {
        return [
            'Empresa de tecnologia da informação',
            'Empresa de energia solar',
            'Serviço de engenharia',
            'Empresa química',
            'Empresa de energia',
            'Empresa de telecomunicações',
            'Agrimensor',
            'Assistência Técnica',
            'Loja de Eletrônicos',
            'Informática',
            'Serviços de TI',
            'Desenvolvimento de Software',
            'Suporte Técnico',
            'Internet e Redes',
            'Loja de Celulares',
            'Automação Comercial',
            'Consultoria em TI',
            'Monitoramento e Segurança',
            'Hardware e Componentes',
            'Provedor de Internet',
        ];
    }
}