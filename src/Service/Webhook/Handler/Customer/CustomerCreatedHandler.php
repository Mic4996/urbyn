<?php

namespace App\Service\Webhook\Handler\Customer;

use App\Service\Stripe\UserService;
use App\Service\Webhook\Handler\EventHandlerInterface;
use Stripe\Event;
use Symfony\Component\HttpFoundation\Response;

class CustomerCreatedHandler implements EventHandlerInterface
{
    public function __construct(
        private readonly UserService $userService
    ) {}

    public function supports(string $eventType): bool
    {
        return $eventType === 'customer.created';
    }

    public function handle(Event $event): Response
    {
        $this->userService->attachStripeCustomerId(
            $event->data->object
        );
        return new Response(
            'ID de cliente Stripe associado com sucesso ao usuário.', 
            Response::HTTP_OK
        );
    }

}