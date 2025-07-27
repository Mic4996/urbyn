<?php

namespace App\Service\Webhook\Handler\Subscription;

use App\Service\Stripe\StripeSubscriptionService;
use App\Service\Webhook\Handler\EventHandlerInterface;
use Stripe\Event;
use Symfony\Component\HttpFoundation\Response;

class SubscriptionCreatedHandler implements EventHandlerInterface
{
    public function __construct(
        private readonly StripeSubscriptionService $subscriptionService
    ) {}

    public function supports(string $eventType): bool
    {
        return $eventType === 'customer.subscription.created';
    }

    public function handle(Event $event): Response
    {
        $this->subscriptionService->processSubscriptionUpdate(
            $event->data->object
        );
        return new Response(
            'Assinatura de plano Stripe criada com sucesso para o usuário.', 
            Response::HTTP_OK
        );
    }

}