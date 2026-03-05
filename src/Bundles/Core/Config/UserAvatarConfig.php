<?php

namespace App\Bundles\Core\Config;

use App\Bundles\Core\Config\AbstractMediaConfig;

class UserAvatarConfig extends AbstractMediaConfig
{
    protected function getParameterPrefix(): string
    {
        return 'core_bundle.user_avatar';
    }
}