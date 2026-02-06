<?php

namespace App\Bundles\Core\Contracts\Platform;

use App\Bundles\Core\Entity\Workspace\WorkspaceProfile;
use App\Contracts\RedirectableExceptionInterface;

/**
 * Interface base para erros de plugins/serviços solicitados pelo cliente
 */
interface PluginClientExceptionInterface extends RedirectableExceptionInterface {
    public function getWorkspace(): WorkspaceProfile;
}