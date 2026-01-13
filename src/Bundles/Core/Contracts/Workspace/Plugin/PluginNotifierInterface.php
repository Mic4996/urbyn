<?php

namespace App\Bundles\Core\Contracts\Workspace\Plugin;

use App\Bundles\Core\Contracts\Workspace\WorkspaceProfileInterface;

interface PluginNotifierInterface
{
    /**
     * Retorna a contagem de notificações internas do plugin para o perfil.
     */
    public function getNotificationsCount(WorkspaceProfileInterface $profile): int;
}
