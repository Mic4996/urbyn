<?php

namespace App\Bundles\PaymentBundle\Service\Webhook\Stripe\Customer;

use App\Bundles\PaymentBundle\Contract\EventHandlerInterface;
use App\Bundles\PaymentBundle\Service\CustomerService;
use Stripe\Event;
use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;
use Symfony\Component\HttpFoundation\Response;

#[AutoconfigureTag('webhooks.handler')]
class CustomerUpdatedHandler implements EventHandlerInterface
{
    public function __construct(
        private readonly CustomerService $customerService
    ) {}

    public function supports(string $eventType): bool
    {
        return $eventType === 'customer.updated';
    }

    public function handle(mixed $event): Response
    {
        return new Response(
            'Logica de atualização nao implementada!', 
            Response::HTTP_OK
        );
    }

}