<?php

namespace App\Service\Webhook\Handler\PaymentMethod;

use App\Service\Stripe\CardService;
use App\Service\Webhook\Handler\EventHandlerInterface;
use Psr\Log\LoggerInterface;
use Stripe\Event;
use Symfony\Component\HttpFoundation\Response;

class PaymentMethodDetachedHandler implements EventHandlerInterface
{
    public function __construct(
        private readonly CardService $cardService,
        private readonly LoggerInterface $logger
    ) {}

    public function supports(string $eventType): bool
    {
        return $eventType === 'payment_method.detached';
    }

    public function handle(Event $event): Response
    {
        /** @var \Stripe\PaymentMethod $paymentMethod */
        $paymentMethod = $event->data->object;

        $this->cardService->removeCardById($paymentMethod->id);

        $this->logger->info('Cartão deletado com sucesso!', [
            'id' => $paymentMethod->id
        ]);

        return new Response(
            'Método de pagamento removido com sucesso.', 
            Response::HTTP_OK
        );
    }

}