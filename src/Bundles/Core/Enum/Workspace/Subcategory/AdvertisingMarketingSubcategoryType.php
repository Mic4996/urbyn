<?php

namespace App\Bundles\Core\Enum\Workspace\Subcategory;

use App\Bundles\Core\Enum\Workspace\LabelledEnumInterface;

enum AdvertisingMarketingSubcategoryType: string implements LabelledEnumInterface
{

    // Agencia de marketing
    case AGENCIA_DE_MARKETING = 'agencia-de-marketing';

    // Serviço de marketing na internet
    case SERVICO_DE_MARKETING_NA_INTERNET = 'servico-de-marketing-na-internet';

    //Agencia de midia social
    case AGENCIA_DE_MIDIA_SOCIAL = 'agencia-de-midia-social';

    // Agencia de publicidade
    case AGENCIA_DE_PUBLICIDADE = 'agencia-de-publicidade';

    // Serviço de telemarketing
    case SERVICO_DE_TELEMARKETING = 'servico-de-telemarketing';

    // Agencia de midia
    case AGENCIA_DE_MIDIA = 'agencia-de-midia';


    public function getLabel(): string
    {
        return match($this) {
            self::AGENCIA_DE_MARKETING => 'Agência de marketing',
            self::SERVICO_DE_MARKETING_NA_INTERNET => 'Serviço de marketing na internet',
            self::AGENCIA_DE_MIDIA_SOCIAL => 'Agência de mídia social',
            self::AGENCIA_DE_PUBLICIDADE => 'Agência de publicidade',
            self::SERVICO_DE_TELEMARKETING => 'Serviço de telemarketing',
            self::AGENCIA_DE_MIDIA => 'Agência de mídia',
        };
    }

}