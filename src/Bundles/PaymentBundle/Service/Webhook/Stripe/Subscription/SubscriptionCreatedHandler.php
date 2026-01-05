<?php

namespace App\Bundles\PaymentBundle\Service\Webhook\Stripe\Subscription;

use App\Bundles\PaymentBundle\Contract\EventHandlerInterface;
use App\Bundles\PaymentBundle\Service\SubscriptionService;
use Stripe\Event;
use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;
use Symfony\Component\HttpFoundation\Response;

#[AutoconfigureTag('webhooks.handler')]
class SubscriptionCreatedHandler implements EventHandlerInterface
{
    public function __construct(
        private readonly SubscriptionService $subscriptionService
    ) {}

    public function supports(string $eventType): bool
    {
        return $eventType === 'customer.subscription.created';
    }

    public function handle(mixed $event): Response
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