<?php

namespace App\Bundles\PaymentBundle\Webhook\Stripe\Subscription;

use App\Bundles\PaymentBundle\Contract\EventHandlerInterface;
use App\Bundles\PaymentBundle\Service\SubscriptionService;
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
        $this->subscriptionService->handleSync(
            $event->data->object->id, 
            'create'
        );

        return new Response(
            'Assinatura de plano Stripe criada com sucesso para o usuário.', 
            Response::HTTP_OK
        );
    }
}