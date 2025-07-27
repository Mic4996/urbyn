<?php

namespace App\Service\Webhook\Handler\Subscription;

use App\Service\Stripe\StripeSubscriptionService;
use App\Service\Webhook\Handler\EventHandlerInterface;
use Stripe\Event;
use Symfony\Component\HttpFoundation\Response;

class SubscriptionDeletedHandler implements EventHandlerInterface
{
    public function __construct(
        private readonly StripeSubscriptionService $subscriptionService
    ) {}

    public function supports(string $eventType): bool
    {
        return $eventType === 'customer.subscription.deleted';
    }

    public function handle(Event $event): Response
    {
        $this->subscriptionService->processSubscriptionCancellation(
            $event->data->object
        );
        return new Response(
            'Assinatura cancelada com sucesso!', 
            Response::HTTP_OK
        );
    }

}