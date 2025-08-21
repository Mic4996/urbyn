<?php

namespace App\Bundles\Workspace\AppBusinessBundle\Enum;

enum HourType: string
{
    case SELECTED_TIME = 'selected_time';
    case FULL_TIME = 'full_time';
    case SCHEDULING = 'scheduling';

    public function getLabel(): string
    {
        return match ($this) {
            self::SELECTED_TIME => 'Aberto no horário selecionado',
            self::FULL_TIME => 'Sempre aberto',
            self::SCHEDULING => 'Somente com hora marcada',
        };
    }

    public static function getAllowedHoursTypes(): array
    {
        return [
            self::SELECTED_TIME->value => 'Aberto no horário selecionado',
            self::FULL_TIME->value => 'Sempre aberto',
            self::SCHEDULING->value => 'Somente com hora marcada'
        ];
    }

    /**
     * Retorna as opções tipos de horários permitidos.
     * 
     * @return array<string>
     */
    public static function toChoice(): array
    {
        return [
            "Aberto no horário selecionado" => self::SELECTED_TIME,
            "Sempre aberto" => self::FULL_TIME,
            "Somente com hora marcada" => self::SCHEDULING
        ];
    }
}