<?php

namespace App\Bundles\Core\Validator\Workspace;

use App\Bundles\Core\Contracts\Workspace\Validator\WorkspaceStateValidatorInterface;
use App\Bundles\Core\Entity\Workspace\WorkspaceProfile;
use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;

#[AutoconfigureTag('app.workspace_state_validator')]
class AddressRequiredValidator implements WorkspaceStateValidatorInterface
{
    public function validate(WorkspaceProfile $profile, bool $targetState): void
    {
        if ($targetState === true) {
            if ($profile->getAddresses()->isEmpty()) {
                throw new \DomainException("O perfil precisa de pelo menos um endereço cadastrado para ser ativado.");
            }
        }
    }
}