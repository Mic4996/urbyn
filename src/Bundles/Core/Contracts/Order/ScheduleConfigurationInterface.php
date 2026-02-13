<?php

namespace App\Bundles\Core\Contracts\Order;

interface ScheduleConfigurationInterface {
    public function getScheduleOptions(): array;
    public function getDayOptions(): array;
}