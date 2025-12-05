<?php

namespace App\Bundles\PaymentBundle\Service\Webhook\Stripe\Subscription;

use App\Bundles\PaymentBundle\Contract\EventHandlerInterface;
use App\Bundles\PaymentBundle\Service\SubscriptionService;
use Stripe\Event;
use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;
use Symfony\Component\HttpFoundation\Response;

#[AutoconfigureTag('webhooks.handler')]
class SubscriptionDeletedHandler implements EventHandlerInterface
{
    public function __construct(
        private readonly SubscriptionService $subscriptionService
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