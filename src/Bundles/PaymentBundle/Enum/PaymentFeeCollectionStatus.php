<?php

namespace App\Bundles\PaymentBundle\Enum;

enum PaymentFeeCollectionStatus: string
{
    case NOT_APPLICABLE = 'not_applicable'; // Ex: Mercado Pago ou pagamentos manuais
    case PENDING = 'pending';               // Criado no Stripe, mas webhook ainda não bateu
    case COLLECTED = 'collected';           // Sucesso no Transfer Reversal
    case FAILED = 'failed';                 // Houve erro na coleta (ex: falta de saldo)

    public function label(): string
    {
        return match($this) {
            self::NOT_APPLICABLE => 'Não se aplica',
            self::PENDING => 'Pendente',
            self::COLLECTED => 'Coletado',
            self::FAILED => 'Falha na coleta',
        };
    }
}