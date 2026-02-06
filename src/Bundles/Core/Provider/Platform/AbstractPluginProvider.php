<?php

namespace App\Bundles\Core\Provider\Platform;

use App\Bundles\Core\Contracts\Platform\PluginConfigurationInterface;
use App\Bundles\Core\Contracts\Platform\PluginProviderInterface;
use App\Bundles\Core\Entity\Workspace\WorkspaceProfile;
use App\Bundles\Core\Exception\Platform\{PluginDisabledException, PluginNotInstalledException};
use App\Bundles\Core\Exception\Workspace\WorkspaceDisabledException;

/**
 * @template T of PluginConfigurationInterface
 */
abstract class AbstractPluginProvider implements PluginProviderInterface
{
    protected array $cache = [];

    abstract protected function getPluginDisplayName(): string;

    /**
     * @param T|null $instance
     * @return T
     */
    protected function guard(WorkspaceProfile $profile, ?PluginConfigurationInterface $instance): PluginConfigurationInterface
    {
        if (!$profile->isActive()) {
            throw new WorkspaceDisabledException($profile);
        }

        if (!$instance) {
            throw new PluginNotInstalledException(
                $profile, 
                sprintf("O %s não está configurado em %s.", $this->getPluginDisplayName(), $profile->getName())
            );
        }
        
        if (!$instance->isActive()) {
            throw new PluginDisabledException(
                $profile, 
                sprintf("O %s está temporariamente desativado em %s.", $this->getPluginDisplayName(), $profile->getName())
            );
        }

        return $instance;
    }

    /**
     * Método auxiliar para gerenciar o cache local
     */
    protected function getFromCache(WorkspaceProfile $profile, callable $fallback): PluginConfigurationInterface
    {
        $oid = spl_object_hash($profile);

        if (!isset($this->cache[$oid])) {
            $this->cache[$oid] = $fallback();
        }

        return $this->cache[$oid];
    }

    /**
     * Limpa todo o cache de memória deste provider.
     */
    public function clearCache(): void
    {
        $this->cache = [];
    }

    /**
     * Limpa o cache de um perfil específico.
     */
    public function clearProfileCache(WorkspaceProfile $profile): void
    {
        unset($this->cache[spl_object_hash($profile)]);
    }
}