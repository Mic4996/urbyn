<?php

namespace App\Bundles\Core\Enum\Order;

enum ScheduleType: string
{
    case IMMEDIATE = 'immediate';
    case SCHEDULED = 'scheduled';

    public function isImmediate(): bool
    {
        return $this === self::IMMEDIATE;
    }

    public function isScheduled(): bool
    {
        return $this === self::SCHEDULED;
    }

    public function getLabel(): string
    {
        return match($this) {
            self::IMMEDIATE => 'Imediata',
            self::SCHEDULED => 'Agendada',
        };
    }
}