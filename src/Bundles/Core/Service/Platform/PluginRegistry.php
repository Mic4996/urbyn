<?php

namespace App\Bundles\Core\Service\Platform;

use App\Bundles\Core\Contracts\Workspace\Plugin\PluginInterface;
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
}
