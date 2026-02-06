<?php

namespace App\Bundles\Core\Message\Workspace;

class DeactivateWorkspaceMessage
{
    public function __construct(
        private int $workspaceId,
        private int $retryCount = 0
    ) {}

    public function getWorkspaceId(): int { return $this->workspaceId; }
    public function getRetryCount(): int { return $this->retryCount; }
}