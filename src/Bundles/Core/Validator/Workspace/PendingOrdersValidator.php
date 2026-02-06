<?php

namespace App\Bundles\Core\Validator\Workspace;

use App\Bundles\Core\Contracts\Workspace\Validator\WorkspaceStateValidatorInterface;
use App\Bundles\Core\Entity\Workspace\WorkspaceProfile;
use App\Repository\AbstractOrderRepository;
use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;

#[AutoconfigureTag('app.workspace_state_validator')]
class PendingOrdersValidator implements WorkspaceStateValidatorInterface
{
    public function __construct(private AbstractOrderRepository $repo) {}

    public function validate(WorkspaceProfile $profile, bool $targetState): void
    {
        if ($targetState === false) {
            if ($this->repo->hasPendingOrders($profile)) {
                throw new \DomainException("Existem pedidos não finalizados para este perfil. Conclua-os antes de desativar o perfil.");
            }
        }
    }
}