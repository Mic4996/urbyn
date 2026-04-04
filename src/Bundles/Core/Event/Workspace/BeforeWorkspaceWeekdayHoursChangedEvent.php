<?php

namespace App\Bundles\Core\Event\Workspace;

use App\Bundles\Core\Enum\Workspace\HourType;
use Symfony\Contracts\EventDispatcher\Event;

class BeforeWorkspaceWeekdayHoursChangedEvent extends Event
{
    public const NAME = 'workspace.before_weekday_hours_changed';

    public function __construct(
        private int $workspaceId,
        private HourType $hourType
    ) {}

    public function getWorkspaceId(): int{ return $this->workspaceId; }
    public function getHourType(): HourType { return $this->hourType; }
}