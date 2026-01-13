<?php

namespace App\Bundles\Core\Enum\Workspace\Subcategory;

use App\Bundles\Core\Enum\Workspace\LabelledEnumInterface;

enum OtherSubcategoryType: string implements LabelledEnumInterface
{
    case LOJA_VIRTUAL = 'loja-virtual';
    case MULTINEGOCIOS = 'multinegocios';
    case FREELANCER = 'freelancer';
    case CONSULTORIA = 'consultoria';
    case REPRESENTANTE_COMERCIAL = 'representante-comercial';
    case SERVICO_PERSONALIZADO = 'servico-personalizado';
    case COWORKING = 'coworking';
    case ASSOCIACAO_OU_ENTIDADE = 'associacao-ou-entidade';

    public function getLabel(): string
    {
        return match($this) {
            self::LOJA_VIRTUAL => 'Loja Virtual',
            self::MULTINEGOCIOS => 'Multi Negócios',
            self::FREELANCER => 'Freelancer',
            self::CONSULTORIA => 'Consultoria',
            self::REPRESENTANTE_COMERCIAL => 'Representante Comercial',
            self::SERVICO_PERSONALIZADO => 'Serviço Personalizado',
            self::COWORKING => 'Coworking',
            self::ASSOCIACAO_OU_ENTIDADE => 'Associação ou Entidade',
        };
    }
}
