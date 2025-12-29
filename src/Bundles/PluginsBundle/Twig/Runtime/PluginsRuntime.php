<?php

namespace App\Bundles\PluginsBundle\Twig\Runtime;

use App\Bundles\PluginsBundle\Service\PluginRegistry;
use App\Bundles\Workspace\Contracts\WorkspaceProfileInterface;
use Twig\Extension\RuntimeExtensionInterface;

class PluginsRuntime implements RuntimeExtensionInterface
{
    public function __construct(
        private readonly PluginRegistry $pluginRegistry
    ) {}

    /**
     * Retorna o contador de notificações de um plugin específico.
     */
    public function getPluginNotificationCount(string $pluginIdentifier, WorkspaceProfileInterface $profile): int
    {
        $plugin = $this->pluginRegistry->get($pluginIdentifier);
        
        if (!$plugin) {
            return 0;
        }

        $details = $this->pluginRegistry->getPluginDetails($plugin, $profile);
        
        return $details['notificationCount'] ?? 0;
    }
}