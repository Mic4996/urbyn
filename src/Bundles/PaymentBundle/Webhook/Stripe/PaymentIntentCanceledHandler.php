<?php

namespace App\Bundles\PaymentBundle\Webhook\Stripe;

use App\Bundles\PaymentBundle\Contract\EventHandlerInterface;
use App\Bundles\PaymentBundle\Enum\Gateway;
use App\Bundles\PaymentBundle\Message\ProcessCanceledPaymentMessage;
use App\Bundles\PaymentBundle\Repository\PaymentRepository;
use Psr\Log\LoggerInterface;
use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Messenger\MessageBusInterface;

#[AutoconfigureTag('webhooks.handler')]
class PaymentIntentCanceledHandler implements EventHandlerInterface
{
    public function __construct(
        private readonly PaymentRepository $paymentRepository,
        private readonly MessageBusInterface $bus,
        private readonly LoggerInterface $logger
    ) {}

    public function supports(string $eventType): bool
    {
        return $eventType === 'payment_intent.canceled';
    }

    public function handle(mixed $event): Response
    {
        $intent = $event->data->object;
        $localPaymentId = $intent->metadata->local_payment_id ?? null;

        if (!$localPaymentId) {
            // Log debug caso o ID do pagamento local não esteja presente
            $this->logger->debug('Webhook Stripe: payment_intent.canceled recebido sem local_payment_id.', [
                'intent_id' => $intent->id
            ]);
            return new Response('Ignorado: local_payment_id não encontrado.', Response::HTTP_OK);
        }

        /** @var \App\Bundles\PaymentBundle\Entity\Payment|null $payment */
        $payment = $this->paymentRepository->find($localPaymentId);
        if (!$payment) {
            // Log debug caso o pagamento não seja encontrado
            $this->logger->debug('Webhook Stripe: payment_intent.canceled recebido para um pagamento inexistente.', [
                'intent_id' => $intent->id,
                'local_payment_id' => $localPaymentId
            ]);
            return new Response('Ignorado: pagamento não encontrado.', Response::HTTP_OK);
        }

        if ($payment->getStatus()->isFinal()) {
            return new Response('Ignorado: pagamento já em status final.', Response::HTTP_OK);
        }

        try {
            // Despacha para o Worker
            $this->bus->dispatch(new ProcessCanceledPaymentMessage(
                $payment->getId(),
                $intent->id,
                Gateway::STRIPE
            ));

            return new Response('Cancelamento enfileirado.', Response::HTTP_OK);

        } catch (\Throwable $e) {
            $this->logger->error('[Stripe Webhook] Falha na transação de cancelamento.', [
                'payment_id' => $payment->getId(),
                'intent_id' => $intent->id,
                'error' => $e->getMessage()
            ]);
            return new Response('Erro ao processar fila.', Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }
}