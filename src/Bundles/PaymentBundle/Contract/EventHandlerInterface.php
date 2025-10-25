<?php

namespace App\Bundles\PaymentBundle\Contract;

use Stripe\Event;
use Symfony\Component\HttpFoundation\Response;

interface EventHandlerInterface
{
    public function supports(string $eventType): bool;

    public function handle(Event $event): Response;
}
