<?php

namespace App\Service\Webhook\Handler;

use Stripe\Event;
use Symfony\Component\HttpFoundation\Response;
/**
 * @deprecated since payment-bundle 2.0, use WebhookHandlerInterface and specific handlers instead.
 */
interface EventHandlerInterface
{
    public function supports(string $eventType): bool;

    public function handle(Event $event): Response;
}
