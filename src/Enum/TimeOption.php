<?php

namespace App\Enum;

enum TimeOption: int
{
    case MINUTES_5 = 5;
    case MINUTES_15 = 15;
    case MINUTES_30 = 30;
    case MINUTES_45 = 45;
    case MINUTES_60 = 60;
    case MINUTES_90 = 90;
    case MINUTES_120 = 120;

    public function label(): string
    {
        return match($this) {
            self::MINUTES_5 => '5 minutos',
            self::MINUTES_15 => '15 minutos',
            self::MINUTES_30 => '30 minutos',
            self::MINUTES_45 => '45 minutos',
            self::MINUTES_60 => '1 hora',
            self::MINUTES_90 => '1h 30min',
            self::MINUTES_120 => '2 horas',
        };
    }
}
