<?php

namespace App\Bundles\Core\Contracts\Platform;

use App\Bundles\Core\Entity\Workspace\WorkspaceProfile;

interface PluginProviderInterface
{
    /**
     * Retorna a entidade principal do plugin (ex: Booking, DeliverySettings).
     */
    public function getSettings(WorkspaceProfile $profile): object;

    /**
     * Verifica se o plugin está disponível para uso pelo cliente final.
     */
    public function isAvailable(WorkspaceProfile $profile): bool;
}