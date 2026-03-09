<?php

namespace App\Bundles\Core\Event\Workspace;

use App\Bundles\Core\Entity\Workspace\WorkspaceProfile;
use Symfony\Contracts\EventDispatcher\Event;

class WorkspaceProfilePreDeleteEvent extends Event
{
    public const NAME = 'workspace.profile_pre_delete';

    public function __construct(
        private readonly WorkspaceProfile $profile
    ) {}

    public function getProfile(): WorkspaceProfile
    {
        return $this->profile;
    }
}