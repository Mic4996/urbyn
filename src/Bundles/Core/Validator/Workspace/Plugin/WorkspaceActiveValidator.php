<?php

namespace App\Bundles\Core\Validator\Workspace\Plugin;

use App\Bundles\Core\Contracts\Workspace\Plugin\PluginStateValidatorInterface;
use App\Bundles\Core\Entity\Workspace\WorkspaceProfile;
use App\Bundles\Core\Exception\Workspace\WorkspaceDisabledException;
use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;

#[AutoconfigureTag('app.plugin_state_validator')]
class WorkspaceActiveValidator implements PluginStateValidatorInterface
{
    public function validate(WorkspaceProfile $profile, bool $targetState): void
    {
        // Se o gestor quer ATIVAR um plugin, o perfil precisa estar ativo.
        if ($targetState === true && !$profile->isActive()) {
            $message = sprintf(
                "Operação não permitida: O perfil '%s' precisa estar ativo para habilitar plugins.", 
                $profile->getName()
            );
            throw new WorkspaceDisabledException($profile, $message);
        }
    }

    public function supports(string $pluginAlias): bool {
        return true;
    }
}