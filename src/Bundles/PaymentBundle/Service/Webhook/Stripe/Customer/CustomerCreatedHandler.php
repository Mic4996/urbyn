<?php

namespace App\Bundles\PaymentBundle\Service\Webhook\Stripe\Customer;

use App\Bundles\PaymentBundle\Contract\EventHandlerInterface;
use App\Bundles\PaymentBundle\Service\CustomerService;
use Stripe\Event;
use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;
use Symfony\Component\HttpFoundation\Response;

#[AutoconfigureTag('webhooks.handler')]
class CustomerCreatedHandler implements EventHandlerInterface
{
    public function __construct(
        private readonly CustomerService $customerService
    ) {}

    public function supports(string $eventType): bool
    {
        return $eventType === 'customer.created';
    }

    public function handle(Event $event): Response
    {
        $this->customerService->attachCustomerId(
            $event->data->object
        );
        return new Response(
            'ID de cliente Stripe associado com sucesso ao usuário.', 
            Response::HTTP_OK
        );
    }

}