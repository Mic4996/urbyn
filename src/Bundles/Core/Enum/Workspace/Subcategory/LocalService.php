<?php

namespace App\Bundles\Core\Enum\Workspace\Subcategory;

use App\Bundles\Core\Enum\Workspace\CategoryType;
use App\Bundles\Core\Enum\Workspace\SubcategoryInterface;
use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;

#[AutoconfigureTag('app.subcategory_provider')]
class LocalService implements SubcategoryInterface
{
    public static function getCategory(): CategoryType
    {
        return CategoryType::LOCAL_SERVICE;
    }

    public static function getList(): array
    {
        return [
            'Serviço comercial',
            'Promotor(a) de eventos',
            'Serviço de segurança',
            'Serviço de impressão',
            'Fotografia e videografia',
            'Serviço de conserto de computadores',
            'Reforma residencial',
            'Lavanderia',
            'Serviço de escrita',
            'Cibercafé',
            'Florista',
            'Fornecedor de água engarrafada',
            'Serviço de costura e alterações',
            'Lavagem a seco',
            'Consultor de carreira',
            'Chaveiro',
            'Sapataria',
            'Serviço de reparo de bicicletas',
            'Jardinagem',
            'Dedetização',
            'Transporte e mudança',
            'Segurança',
            'Serviços de telecomunicação',
            'Serviços de TI',
        ];
    }
}