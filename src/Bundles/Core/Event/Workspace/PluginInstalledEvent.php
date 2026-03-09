<?php

namespace App\Bundles\Core\Event\Workspace;

use App\Bundles\Core\Entity\Platform\PluginInstallation;
use Symfony\Contracts\EventDispatcher\Event;

class PluginInstalledEvent extends Event
{
    public const NAME = 'plugin.installed';

    public function __construct(
        private readonly PluginInstallation $installation
    ) {}

    public function getInstallation(): PluginInstallation
    {
        return $this->installation;
    }
}