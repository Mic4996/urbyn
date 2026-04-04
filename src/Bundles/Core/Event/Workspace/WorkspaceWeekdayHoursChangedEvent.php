<?php

namespace App\Bundles\Core\Event\Workspace;

use App\Bundles\Core\Enum\Workspace\HourType;
use Symfony\Contracts\EventDispatcher\Event;

class WorkspaceWeekdayHoursChangedEvent extends Event
{
    public const NAME = 'workspace.weekday_hours_changed';

    public function __construct(
        private int $workspaceId,
        private HourType $hourType,
        private string $workspaceName,
    ) {}

    public function getWorkspaceId(): int{ return $this->workspaceId; }
    public function getHourType(): HourType { return $this->hourType; }
    public function getWorkspaceName(): string { return $this->workspaceName; }
}