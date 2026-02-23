<?php

namespace App\Bundles\Workspace\Commercial\Config;

use App\Bundles\Core\Config\AbstractMediaConfig;

class LogoConfig extends AbstractMediaConfig
{
    protected function getParameterPrefix(): string
    {
        return 'commercial_bundle.logo';
    }
}