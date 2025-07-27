<?php

namespace App\Service\Webhook\Handler\PaymentMethod;

use App\Service\Stripe\PaymentMethodService;
use App\Service\Webhook\Handler\EventHandlerInterface;
use Psr\Log\LoggerInterface;
use Stripe\Event;
use Symfony\Component\HttpFoundation\Response;

class PaymentMethodAttachedHandler implements EventHandlerInterface
{
    public function __construct(
        private readonly PaymentMethodService $paymentMethodService,
        private readonly LoggerInterface $logger
    ) {}

    public function supports(string $eventType): bool
    {
        return $eventType === 'payment_method.attached';
    }

    public function handle(Event $event): Response
    {
        /** @var \Stripe\PaymentMethod $paymentMethod */
        $paymentMethod = $event->data->object;

        $this->paymentMethodService->handlePaymentMethodAttached($paymentMethod);

        $this->logger->info('Método de pagamento associado com sucesso ao usuario.', [
            'id' => $paymentMethod->id
        ]);

        return new Response(
            'Método de pagamento associado com sucesso ao usuario.', 
            Response::HTTP_OK
        );
    }

}