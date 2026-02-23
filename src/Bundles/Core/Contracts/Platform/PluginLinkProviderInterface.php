<?php

namespace App\Bundles\Core\Contracts\Platform;

use App\Bundles\Core\Contracts\Workspace\WorkspaceProfileInterface;

interface PluginLinkProviderInterface
{
    /**
     * Verifica se este provider suporta o objeto ou identificador informado.
     */
    public function supports(mixed $subject): bool;

    public function getClientLink(WorkspaceProfileInterface $profile, mixed $subject = null): string;

    public function getAdminLink(WorkspaceProfileInterface $profile, mixed $subject = null): string;
}