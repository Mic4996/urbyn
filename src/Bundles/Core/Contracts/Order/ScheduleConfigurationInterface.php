<?php

namespace App\Bundles\Core\Contracts\Order;

/**
 * @deprecated
 */
interface ScheduleConfigurationInterface {
    public function getScheduleOptions(): array;
    public function getDayOptions(): array;
}