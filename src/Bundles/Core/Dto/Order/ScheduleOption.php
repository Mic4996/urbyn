<?php

namespace App\Bundles\Core\Dto\Order;

use App\Bundles\Core\Enum\Order\ScheduleType;

class ScheduleOption
{
    public function __construct(
        private readonly ScheduleType $type,
        private readonly string $label,
        private readonly string $description,
        private readonly string $icon = 'lucide:calendar-range',
    ) {}

    public function getType(): ScheduleType { return $this->type; }
    public function getLabel(): string { return $this->label; }
    public function getDescription(): string { return $this->description; }
    public function getIcon(): string { return $this->icon; }
}