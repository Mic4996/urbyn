<?php

namespace App\Bundles\Core\Event\Workspace;

use Symfony\Contracts\EventDispatcher\Event;

class WorkspaceStateChangedEvent extends Event
{
    public const NAME = 'workspace.state_changed';

    public function __construct(
        private int $workspaceId,
        private bool $isActive,
        private ?string $workspaceName = null,
        private ?string $reason = null
    ) {}

    public function getWorkspaceId(): int{ return $this->workspaceId; }
    public function isActive(): bool { return $this->isActive; }
    public function getWorkspaceName(): ?string { return $this->workspaceName; }
    public function getReason(): ?string { return $this->reason; }
}