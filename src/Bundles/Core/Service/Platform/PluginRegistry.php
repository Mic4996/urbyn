<?php

namespace App\Bundles\Core\Service\Platform;

use App\Bundles\Core\Contracts\Workspace\Plugin\PluginInterface;
use App\Bundles\Core\Contracts\Workspace\Plugin\PluginNotifierInterface;
use App\Bundles\Core\Contracts\Workspace\WorkspaceProfileInterface;
use Symfony\Component\DependencyInjection\Attribute\AutowireIterator;

class PluginRegistry
{
    /**
     * @var array<string, PluginInterface>
     */
    private array $plugins = [];

    /**
     * @param iterable<PluginInterface> $plugins
     */
    public function __construct(
        #[AutowireIterator(tag: 'platform.plugin')]
        iterable $plugins)
    {
        foreach ($plugins as $plugin) {
            if ($plugin instanceof PluginInterface) {
                $this->plugins[$plugin->getIdentifier()] = $plugin;
            }
        }
    }

    /**
     * Retorna todos os plugins
     *
     * @return array<string, PluginInterface>
     */
    public function all(): array
    {
        return $this->plugins;
    }

    public function get(string $identifier): ?PluginInterface
    {
        return $this->plugins[$identifier] ?? null;
    }

    /**
     * Retorna detalhes completos do plugin, incluindo rota e notificações.
     *
     * @return array{route: string, notificationCount: int}
     */
    public function getPluginDetails(PluginInterface $plugin, WorkspaceProfileInterface $profile): array
    {
        $notificationCount = 0;
        if ($plugin instanceof PluginNotifierInterface) {
            $notificationCount = $plugin->getNotificationsCount($profile);
        }

        return [
            'route' => $plugin->getManagerRouteName(),
            'routeParams' => $plugin->getManagerRouteParams($profile),
            'notificationCount' => $notificationCount,
        ];
    }

    /**
     * Retorna apenas plugins que notificam
     *
     * @return array<string, PluginNotifierInterface>
     */
    public function notifiers(): array
    {
        return array_filter(
            $this->plugins,
            fn ($plugin) => $plugin instanceof PluginNotifierInterface
        );
    }
}
