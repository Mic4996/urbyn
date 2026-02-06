<?php

namespace App\Bundles\Core\Contracts\Workspace\Plugin;

use App\Bundles\Core\Entity\Workspace\WorkspaceProfile;

interface PluginStateValidatorInterface
{
    /**
     * Retorna true se a transição for permitida.
     * Lança uma exceção detalhada caso contrário.
     */
    public function validate(WorkspaceProfile $profile, bool $targetState): void;

    /**
     * Define se este validador deve rodar para este plugin específico.
     */
    public function supports(string $pluginAlias): bool;
}