<?php

namespace App\Bundles\SupportBundle\EventListener;

use App\Bundles\SupportBundle\Entity\TicketEvent;
use App\Bundles\SupportBundle\Enum\TicketEventType;
use App\Bundles\SupportBundle\Service\WebSocketNotifier;
use Doctrine\Bundle\DoctrineBundle\Attribute\AsEntityListener;
use Doctrine\ORM\Events;

#[AsEntityListener(event: Events::postPersist, entity: TicketEvent::class)]
class TicketEventListener
{
    public function __construct(
        private readonly WebSocketNotifier $webSocketNotifier,
    ) {}

    public function __invoke(TicketEvent $event): void
    {
        $ticket = $event->getTicket();
        if($ticket === null){
            return;
        }

        $payload = $event->getPayload();
        if($payload === null){
            return;
        }

        if($event->getEventType() !== TicketEventType::STATUS_CHANGED) {
            return;
        }
        
        $this->webSocketNotifier->notifyTicketStateChange($ticket->getId(), $payload);
    }
}