<?php

namespace App\Bundles\Core\Validator\Workspace;

use App\Bundles\Core\Contracts\Workspace\Validator\WorkspaceStateValidatorInterface;
use App\Bundles\Core\Entity\Workspace\WorkspaceProfile;
use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;

#[AutoconfigureTag('app.workspace_state_validator')]
class ContactRequiredValidator implements WorkspaceStateValidatorInterface
{
    public function validate(WorkspaceProfile $profile, bool $targetState): void
    {
        if ($targetState === true && $profile->getType()->isCommercial()) {
            $contact = $profile->getContact();
            if (null === $contact || empty($contact->getPhone())) {
                throw new \DomainException("O perfil precisa de um telefone de contato para ser ativado.");
            }
        }
    }
}