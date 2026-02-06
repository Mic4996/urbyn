<?php

namespace App\Bundles\Core\Validator\Workspace\Guard;

use App\Bundles\Core\Contracts\Workspace\Validator\WorkspaceHoursValidatorInterface;
use App\Bundles\Core\Entity\Workspace\WorkspaceProfile;
use App\Bundles\Core\Enum\Workspace\HourType;
use Symfony\Component\DependencyInjection\Attribute\AutowireIterator;

class WorkspaceHoursStateGuard
{
    /** @param iterable<WorkspaceHoursValidatorInterface> $validators */
    public function __construct(
        #[AutowireIterator(tag: 'app.workspace_hours_validator')]
        private iterable $validators
    ) {}

    public function checkTransition(WorkspaceProfile $profile, HourType $targetHourType): void
    {
        foreach ($this->validators as $validator) {
            $validator->validate($profile, $targetHourType);
        }
    }
}