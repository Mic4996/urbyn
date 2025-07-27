<?php

namespace App\Service\Webhook\Handler\Customer;

use App\Service\Stripe\UserService;
use App\Service\Webhook\Handler\EventHandlerInterface;
use Stripe\Event;
use Symfony\Component\HttpFoundation\Response;

class CustomerUpdatedHandler implements EventHandlerInterface
{
    public function __construct(
        private readonly UserService $userService
    ) {}

    public function supports(string $eventType): bool
    {
        return $eventType === 'customer.updated';
    }

    public function handle(Event $event): Response
    {
        return new Response(
            'Logica de atualização nao implementada!', 
            Response::HTTP_OK
        );
    }

}