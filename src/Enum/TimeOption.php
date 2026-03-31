<?php

namespace App\Enum;

enum TimeOption: int
{
    //case MINUTES_5 = 5;
    //case MINUTES_10 = 10;
    case MINUTES_15 = 15;
    case MINUTES_30 = 30;
    case MINUTES_45 = 45;
    case MINUTES_60 = 60;
    case MINUTES_90 = 90;
    case MINUTES_120 = 120;
    case MINUTES_150 = 150;
    case MINUTES_180 = 180;
    case MINUTES_210 = 210;
    case MINUTES_240 = 240;
    case MINUTES_300 = 300;
    case MINUTES_360 = 360;
    case HOURS_12 = 720;
    case HOURS_24 = 1440;
    case HOURS_48 = 2880;

    public function label(): string
    {
        return match($this) {
            //self::MINUTES_5 => '5 minutos',
            //self::MINUTES_10 => '10 minutos',
            self::MINUTES_15 => '15 minutos',
            self::MINUTES_30 => '30 minutos',
            self::MINUTES_45 => '45 minutos',
            self::MINUTES_60 => '1 hora',
            self::MINUTES_90 => '1h 30min',
            self::MINUTES_120 => '2 horas',
            self::MINUTES_150 => '2h 30min',
            self::MINUTES_180 => '3 horas',
            self::MINUTES_210 => '3h 30min',
            self::MINUTES_240 => '4 horas',
            self::MINUTES_300 => '5 horas',
            self::MINUTES_360 => '6 horas',
            self::HOURS_12 => '12 horas',
            self::HOURS_24 => '24 horas (1 dia)',
            self::HOURS_48 => '48 horas (2 dias)',
        };
    }

    public static function getChoices(): array
    {
        $choices = [];
        foreach (self::cases() as $case) {
            $choices[$case->label()] = $case->value;
        }
        return $choices;
    }
}