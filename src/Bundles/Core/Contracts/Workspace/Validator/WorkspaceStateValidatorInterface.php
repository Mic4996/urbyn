<?php

namespace App\Bundles\Core\Contracts\Workspace\Validator;

use App\Bundles\Core\Entity\Workspace\WorkspaceProfile;

interface WorkspaceStateValidatorInterface
{
    /**
     * @param bool $targetState O estado que o gestor quer aplicar (true = ativar)
     */
    public function validate(WorkspaceProfile $profile, bool $targetState): void;
}