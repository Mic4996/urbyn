<?php

namespace App\Enum;

enum OrderChangeField: string
{
    case STATUS = 'status';
    case PAYMENT_FLOW = 'payment_flow';
    case PAYMENT_METHOD = 'payment_method';
    case LOGISTICS = 'logistics';
    case SCHEDULE = 'schedule';
    case ADJUSTMENTS = 'adjustments';

    /**
     * Retorna o nome amigável para exibição no histórico.
     */
    public function label(): string
    {
        return match ($this) {
            self::STATUS => 'Status do pedido',
            self::PAYMENT_FLOW => 'Fluxo de pagamento',
            self::PAYMENT_METHOD => 'Método de pagamento',
            self::LOGISTICS => 'Logística',
            self::SCHEDULE => 'Agendamento',
            self::ADJUSTMENTS => 'Ajustes',
        };
    }

    /**
     * Retorna um ícone do Lucide correspondente ao campo.
     */
    public function icon(): string
    {
        return match ($this) {
            self::STATUS => 'lucide:refresh-cw',
            self::PAYMENT_FLOW => 'lucide:credit-card',
            self::PAYMENT_METHOD => 'lucide:credit-card',
            self::LOGISTICS => 'lucide:truck',
            self::SCHEDULE => 'lucide:calendar-range',
            self::ADJUSTMENTS => 'lucide:sliders-horizontal',
        };
    }

    public function isStatus(): bool
    {
        return $this === self::STATUS;
    }

    public function isAdjustment(): bool
    {
        return $this === self::ADJUSTMENTS;
    }

}
