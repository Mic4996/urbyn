<?php

namespace App\Bundles\PaymentBundle\Enum;

enum BankCode: string
{
    case BANCO_DO_BRASIL = '001';
    case CAIXA_ECONOMICA = '104';
    case BRADESCO = '237';
    case ITAU = '341';
    case SANTANDER = '033';
    case NUBANK = '260';
    case INTER = '077';
    case SICREDI = '748';
    case SICOOB = '756';
    case BANCO_ORIGINAL = '212';
    case BTG_PACTUAL = '208';
    case C6_BANK = '336';
    case MERCADO_PAGO = '323';
    case PAGBANK = '290';
    case STONE = '197';
    case BANCO_PAN = '623';
    case NEXT = '237N'; // usa o mesmo código do Bradesco
    case SAFRA = '422';
    case BANRISUL = '041';
    case CREDITAS = '342';

    public function label(): string
    {
        return match ($this) {
            self::BANCO_DO_BRASIL => 'Banco do Brasil (001)',
            self::CAIXA_ECONOMICA => 'Caixa Econômica Federal (104)',
            self::BRADESCO => 'Bradesco (237)',
            self::ITAU => 'Itaú (341)',
            self::SANTANDER => 'Santander (033)',
            self::NUBANK => 'Nubank (260)',
            self::INTER => 'Banco Inter (077)',
            self::SICREDI => 'Sicredi (748)',
            self::SICOOB => 'Sicoob (756)',
            self::BANCO_ORIGINAL => 'Banco Original (212)',
            self::BTG_PACTUAL => 'BTG Pactual (208)',
            self::C6_BANK => 'C6 Bank (336)',
            self::MERCADO_PAGO => 'Mercado Pago (323)',
            self::PAGBANK => 'PagBank (290)',
            self::STONE => 'Stone (197)',
            self::BANCO_PAN => 'Banco PAN (623)',
            self::NEXT => 'Next (237N)',
            self::SAFRA => 'Banco Safra (422)',
            self::BANRISUL => 'Banrisul (041)',
            self::CREDITAS => 'Creditas (342)',
        };
    }
}
