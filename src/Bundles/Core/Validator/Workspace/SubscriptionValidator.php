<?php

namespace App\Bundles\Core\Validator\Workspace;

use App\Bundles\Core\Contracts\Workspace\Validator\WorkspaceStateValidatorInterface;
use App\Bundles\Core\Entity\Workspace\WorkspaceProfile;
use App\Provider\SubscriptionProvider;
use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;

#[AutoconfigureTag('app.workspace_state_validator')]
class SubscriptionValidator implements WorkspaceStateValidatorInterface
{
    public function __construct(private SubscriptionProvider $subProvider) {}

    public function validate(WorkspaceProfile $profile, bool $targetState): void
    {
        if ($targetState === true) {
            if (!$this->subProvider->getDto()->isValid()) {
                throw new \DomainException("Não é possível ativar o perfil: sua assinatura não está válida.");
            }
        }
    }
}