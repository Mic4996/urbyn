<?php

namespace App\Bundles\Core\Service\Platform;

use App\Bundles\Core\Contracts\Workspace\Plugin\PluginKernelInterface;
use Symfony\Component\DependencyInjection\Attribute\AutowireIterator;

class PluginRegistry
{
    /**
     * @var array<string, PluginKernelInterface>
     */
    private array $plugins = [];

    /**
     * @param iterable<PluginKernelInterface> $plugins
     */
    public function __construct(
        #[AutowireIterator(tag: 'platform.plugin')]
        iterable $plugins)
    {
        foreach ($plugins as $plugin) {
            if ($plugin instanceof PluginKernelInterface) {
                $this->plugins[$plugin->getIdentifier()] = $plugin;
            }
        }
    }

    /**
     * Retorna todos os plugins
     *
     * @return array<string, PluginKernelInterface>
     */
    public function all(): array
    {
        return $this->plugins;
    }

    public function get(string $identifier): ?PluginKernelInterface
    {
        return $this->plugins[$identifier] ?? null;
    }
}
