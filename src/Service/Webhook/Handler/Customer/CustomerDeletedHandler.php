<?php

namespace App\Service\Webhook\Handler\Customer;

use App\Service\Stripe\UserService;
use App\Service\Webhook\Handler\EventHandlerInterface;
use Stripe\Event;
use Symfony\Component\HttpFoundation\Response;

class CustomerDeletedHandler implements EventHandlerInterface
{
    public function __construct(
        private readonly UserService $userService
    ) {}

    public function supports(string $eventType): bool
    {
        return $eventType === 'customer.deleted';
    }

    public function handle(Event $event): Response
    {
        $this->userService->deleteStripeCustomerData(
            $event->data->object
        );
        return new Response(
            'Dados do usuário Stripe removidos com sucesso!', 
            Response::HTTP_OK
        );
    }

}