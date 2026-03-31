<?php

namespace App\Bundles\Plugins\Booking\Config;

use App\Bundles\Core\Config\AbstractMediaConfig;

class CategoryMediaConfig extends AbstractMediaConfig
{
    protected function getParameterPrefix(): string
    {
        return 'booking_plugin.category_image';
    }
}