<?php

namespace App\Service\Webhook\Handler\PaymentMethod;

use App\Service\Stripe\PaymentMethodService;
use App\Service\Webhook\Handler\EventHandlerInterface;
use Psr\Log\LoggerInterface;
use Stripe\Event;
use Symfony\Component\HttpFoundation\Response;

class PaymentMethodUpdatedHandler implements EventHandlerInterface
{
    public function __construct(
        private readonly PaymentMethodService $paymentMethodService,
        private readonly LoggerInterface $logger
    ) {}

    public function supports(string $eventType): bool
    {
        return $eventType === 'payment_method.updated';
    }

    public function handle(Event $event): Response
    {
        /** @var \Stripe\PaymentMethod $paymentMethod */
        $paymentMethod = $event->data->object;

        $this->paymentMethodService->handlePaymentMethodUpdated($paymentMethod);

        $this->logger->info('Método de pagamento atualizado com sucesso.', [
            'id' => $paymentMethod->id
        ]);

        return new Response(
            'Método de pagamento atualizado com sucesso.', 
            Response::HTTP_OK
        );
    }

}