<?php

namespace App\Bundles\Core\Contracts\Platform;

use App\Bundles\Core\Entity\Platform\PluginInstallation;
use App\Bundles\Core\Entity\Workspace\WorkspaceProfile;

interface PluginConfigurationInterface
{
    /**
     * Toda configuração de plugin precisa dizer se está ativa ou não.
     */
    public function isActive(): bool;
    
    /**
     * Retornar o Workspace ao qual pertence.
     */
    public function getWorkspace(): WorkspaceProfile;

    /**
     * Obter instalador
     */
    public function getInstallation(): PluginInstallation;
}