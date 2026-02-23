<?php

namespace App\Bundles\Plugins\Booking\Config;

use App\Bundles\Core\Config\AbstractMediaConfig;

class ItemImageConfig extends AbstractMediaConfig
{
    protected function getParameterPrefix(): string
    {
        return 'booking_plugin.item_image';
    }
}