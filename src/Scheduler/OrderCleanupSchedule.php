<?php

namespace App\Scheduler;

use App\Bundles\CoreBundle\Message\Order\CleanupDraftsMessage;
use Symfony\Component\Scheduler\Attribute\AsSchedule;
use Symfony\Component\Scheduler\RecurringMessage;
use Symfony\Component\Scheduler\Schedule;
use Symfony\Component\Scheduler\ScheduleProviderInterface;

#[AsSchedule('global_cleanup')]
class OrderCleanupSchedule implements ScheduleProviderInterface
{
    public function getSchedule(): Schedule
    {
        return (new Schedule())->with(
            // 3. Agora envia a mensagem final centralizada
            RecurringMessage::every('30 seconds', new CleanupDraftsMessage())
        );
    }
}