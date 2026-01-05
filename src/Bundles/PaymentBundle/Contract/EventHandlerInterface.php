<?php

namespace App\Bundles\PaymentBundle\Contract;

use Symfony\Component\HttpFoundation\Response;

interface EventHandlerInterface
{
    public function supports(string $eventType): bool;

    /**
     * O $event pode ser Stripe\Event ou um array/objeto do Mercado Pago.
     */
    public function handle(mixed $event): Response;
}