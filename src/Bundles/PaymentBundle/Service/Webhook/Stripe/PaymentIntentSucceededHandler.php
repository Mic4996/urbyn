<?php

namespace App\Bundles\PaymentBundle\Service\Webhook\Stripe;

use App\Bundles\PaymentBundle\Contract\EventHandlerInterface;
use App\Bundles\PaymentBundle\Message\CollectStripeFeesMessage;
use Psr\Log\LoggerInterface;
use Stripe\PaymentIntent;
use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Messenger\MessageBusInterface;
use Symfony\Component\Messenger\Stamp\DelayStamp;

#[AutoconfigureTag('webhooks.handler')]
class PaymentIntentSucceededHandler implements EventHandlerInterface
{
    public function __construct(
        private readonly MessageBusInterface $bus,
        private readonly LoggerInterface $logger
    ) {}

    public function supports(string $eventType): bool
    {
        return $eventType === 'payment_intent.succeeded';
    }

    public function handle(mixed $event): Response
    {
        /** @var PaymentIntent $paymentIntent */
        $paymentIntent = $event->data->object;

        try {
            $this->logger->info('[Stripe Webhook] Despachando coleta de taxas para fila assíncrona.', [
                'payment_intent_id' => $paymentIntent->id
            ]);

            // Despachamos a mensagem com um delay de 10 segundos (10000ms)
            // Isso dá tempo de sobra para o Stripe consolidar os dados internos.
            $this->bus->dispatch(
                new CollectStripeFeesMessage($paymentIntent->id),
                [new DelayStamp(10000)]
            );

            return new Response('Coleta de taxas agendada.', Response::HTTP_OK);
        } catch (\Throwable $e) {
            $this->logger->error('[Stripe Webhook] Falha ao agendar coleta de taxas', [
                'payment_intent_id' => $paymentIntent->id,
                'error' => $e->getMessage()
            ]);
            
            return new Response('Erro ao agendar processo.', Response::HTTP_OK);
        }
    }
}