<?php

namespace App\Bundles\Workspace\CommercialBundle\Enum;

enum Weekday: string
{
    case SUN = 'sun';
    case MON = 'mon';
    case TUE = 'tue';
    case WED = 'wed';
    case THU = 'thu';
    case FRI = 'fri';
    case SAT = 'sat';

    /**
     * Retorna os dias da semana.
     *
     * @return array
     */
    public function getDays()
    {
        return [
            self::SUN,
            self::MON,
            self::TUE,
            self::WED,
            self::THU,
            self::FRI,
            self::SAT,
        ];
    }

    /**
     * Retorna o nome do dia da semana em português.
     * 
     * @return string
     */
    public function getDayName(): string 
    {
        return match ($this) {
            self::SUN => 'Domingo',
            self::MON => 'Segunda-feira',
            self::TUE => 'Terça-feira',
            self::WED => 'Quarta-feira',
            self::THU => 'Quinta-feira',
            self::FRI => 'Sexta-feira',
            self::SAT => 'Sábado'
        };
    }

    /**
     * Retorna o nome do dia da semana em inglês.
     * 
     * @return string
     */
    public function getEnglishName(): string
    {
        return match ($this) {
            self::SUN => 'Sunday',
            self::MON => 'Monday',
            self::TUE => 'Tuesday',
            self::WED => 'Wednesday',
            self::THU => 'Thursday',
            self::FRI => 'Friday',
            self::SAT => 'Saturday',
        };
    }

    /**
     * Retorna a primeira letra do dia da semana em português.
     * 
     * @return string
     */
    public function getFirstLetter(): string
    {
        return match ($this) {
            self::SUN => 'D',
            self::MON => 'S',
            self::TUE => 'T',
            self::WED => 'Q',
            self::THU => 'Q',
            self::FRI => 'S',
            self::SAT => 'S'
        };
    }

    /**
     * Verifica se o dia informado (ex: 'mon', 'tue', etc.) corresponde a este dia da enum.
     */
    public function matchesDay(string $day): bool
    {
        return strtolower($this->value) === strtolower(substr($day, 0, 3));
    }
}