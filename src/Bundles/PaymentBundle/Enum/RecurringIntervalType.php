<?php

namespace App\Bundles\PaymentBundle\Enum;

enum RecurringIntervalType: string
{
    case DAY = 'day';
    case WEEK = 'week';
    case MONTH = 'month';
    case YEAR = 'year';

    public function getLabel(): string
    {
        return match ($this) {
            self::DAY => 'dia',
            self::WEEK => 'semana',
            self::MONTH => 'mês',
            self::YEAR => 'ano',
        };
    }

}