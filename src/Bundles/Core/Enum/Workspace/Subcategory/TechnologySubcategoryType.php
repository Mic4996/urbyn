<?php

namespace App\Bundles\Core\Enum\Workspace\Subcategory;

use App\Bundles\Core\Enum\Workspace\LabelledEnumInterface;

enum TechnologySubcategoryType: string implements LabelledEnumInterface
{
    case ASSISTENCIA_TECNICA = 'assistencia-tecnica';
    case LOJA_DE_ELETRONICOS = 'loja-de-eletronicos';
    case INFORMÁTICA = 'informatica';
    case SERVICOS_DE_TI = 'servicos-de-ti';
    case DESENVOLVIMENTO_DE_SOFTWARE = 'desenvolvimento-de-software';
    case SUPORTE_TECNICO = 'suporte-tecnico';
    case INTERNET_E_REDES = 'internet-e-redes';
    case LOJA_DE_CELULARES = 'loja-de-celulares';
    case AUTOMACAO_COMERCIAL = 'automacao-comercial';
    case CONSULTORIA_EM_TI = 'consultoria-em-ti';
    case MONITORAMENTO_E_SEGURANCA = 'monitoramento-e-seguranca';
    case HARDWARE_E_COMPONENTES = 'hardware-e-componentes';
    // Provedor de internet
    case PROVEDOR_DE_INTERNET = 'provedor-de-internet';

    public function getLabel(): string
    {
        return match($this) {
            self::ASSISTENCIA_TECNICA => 'Assistência Técnica',
            self::LOJA_DE_ELETRONICOS => 'Loja de Eletrônicos',
            self::INFORMÁTICA => 'Informática',
            self::SERVICOS_DE_TI => 'Serviços de TI',
            self::DESENVOLVIMENTO_DE_SOFTWARE => 'Desenvolvimento de Software',
            self::SUPORTE_TECNICO => 'Suporte Técnico',
            self::INTERNET_E_REDES => 'Internet e Redes',
            self::LOJA_DE_CELULARES => 'Loja de Celulares',
            self::AUTOMACAO_COMERCIAL => 'Automação Comercial',
            self::CONSULTORIA_EM_TI => 'Consultoria em TI',
            self::MONITORAMENTO_E_SEGURANCA => 'Monitoramento e Segurança',
            self::HARDWARE_E_COMPONENTES => 'Hardware e Componentes',
            self::PROVEDOR_DE_INTERNET => 'Provedor de Internet',
        };
    }
}
