<?php

namespace App\Bundles\PaymentBundle\Webhook\Stripe\Subscription;

use App\Bundles\PaymentBundle\Contract\EventHandlerInterface;
use App\Bundles\PaymentBundle\Service\SubscriptionService;
use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;
use Symfony\Component\HttpFoundation\Response;

#[AutoconfigureTag('webhooks.handler')]
class SubscriptionPausedHandler implements EventHandlerInterface
{
    public function __construct(
        private readonly SubscriptionService $subscriptionService
    ) {}

    public function supports(string $eventType): bool
    {
        return $eventType === 'customer.subscription.paused';
    }

    public function handle(mixed $event): Response
    {
        $this->subscriptionService->handleSync(
            $event->data->object->id, 
            'pause'
        );

        return new Response(
            'Assinatura pausada com sucesso!', 
            Response::HTTP_OK
        );
    }
}