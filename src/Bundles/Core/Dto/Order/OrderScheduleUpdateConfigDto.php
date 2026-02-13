<?php

namespace App\Bundles\Core\Dto\Order;

use App\Bundles\Core\Contracts\Order\ScheduleConfigurationInterface;

class OrderScheduleUpdateConfigDto implements ScheduleConfigurationInterface
{
    public function __construct(
        private readonly array $scheduleOptions = [],
        private readonly array $dayOptions = []
    ) {}

    public function getScheduleOptions(): array { return $this->scheduleOptions; }
    public function getDayOptions(): array { return $this->dayOptions; }
}
