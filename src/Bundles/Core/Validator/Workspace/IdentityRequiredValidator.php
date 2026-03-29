<?php

namespace App\Bundles\Core\Validator\Workspace;

use App\Bundles\Core\Contracts\Workspace\Validator\WorkspaceStateValidatorInterface;
use App\Bundles\Core\Entity\Workspace\WorkspaceProfile;
use App\Bundles\Workspace\Commercial\Entity\CommercialAccount;
use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;

/* #[AutoconfigureTag('app.workspace_state_validator')] */
class IdentityRequiredValidator implements WorkspaceStateValidatorInterface
{
    public function validate(WorkspaceProfile $profile, bool $targetState): void
    {
        if ($targetState === true && $profile->getType()->isCommercial()) {
            /** @var CommercialAccount $profile */
            if (empty($profile->getDescription())) {
                throw new \DomainException("O perfil precisa de uma descrição do negócio.");
            }
        }
    }
}