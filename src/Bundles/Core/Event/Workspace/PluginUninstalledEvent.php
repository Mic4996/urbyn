<?php

namespace App\Bundles\Core\Event\Workspace;

use App\Bundles\Core\Entity\Platform\PluginInstallation;
use Symfony\Contracts\EventDispatcher\Event;

class PluginUninstalledEvent extends Event
{
    public const NAME = 'plugin.uninstalled';

    public function __construct(
        private readonly PluginInstallation $installation
    ) {}

    public function getInstallation(): PluginInstallation
    {
        return $this->installation;
    }
}