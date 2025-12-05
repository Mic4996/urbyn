<?php

namespace App\Bundles\PaymentBundle\Service\Webhook\Stripe\Customer;

use App\Bundles\PaymentBundle\Contract\EventHandlerInterface;
use App\Bundles\PaymentBundle\Service\CustomerService;
use Stripe\Event;
use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;
use Symfony\Component\HttpFoundation\Response;

#[AutoconfigureTag('webhooks.handler')]
class CustomerDeletedHandler implements EventHandlerInterface
{
    public function __construct(
        private readonly CustomerService $customerService
    ) {}

    public function supports(string $eventType): bool
    {
        return $eventType === 'customer.deleted';
    }

    public function handle(Event $event): Response
    {
        $this->customerService->deleteLocal(
            $event->data->object
        );
        return new Response(
            'Dados do usuário Stripe removidos com sucesso!', 
            Response::HTTP_OK
        );
    }

}