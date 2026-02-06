<?php

namespace App\Bundles\Core\Contracts\Workspace\Validator;

use App\Bundles\Core\Entity\Workspace\WorkspaceProfile;
use App\Bundles\Core\Enum\Workspace\HourType;

interface WorkspaceHoursValidatorInterface
{
    /**
     * @throws \DomainException Caso a mudança de tipo de horário seja negada
     */
    public function validate(WorkspaceProfile $profile, HourType $targetHourType): void;
}