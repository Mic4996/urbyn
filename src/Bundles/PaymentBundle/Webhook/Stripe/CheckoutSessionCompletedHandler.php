<?php

namespace App\Bundles\PaymentBundle\Webhook\Stripe;

use App\Bundles\PaymentBundle\Contract\EventHandlerInterface;
use App\Bundles\PaymentBundle\Enum\Gateway;
use App\Bundles\PaymentBundle\Message\ProcessApprovedPaymentMessage;
use App\Bundles\PaymentBundle\Repository\PaymentRepository;
use Psr\Log\LoggerInterface;
use Stripe\Checkout\Session;
use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Messenger\MessageBusInterface;

#[AutoconfigureTag('webhooks.handler')]
class CheckoutSessionCompletedHandler implements EventHandlerInterface
{
    public function __construct(
        private readonly PaymentRepository $paymentRepository,
        private readonly MessageBusInterface $bus,
        private readonly LoggerInterface $logger
    ) {}

    public function supports(string $eventType): bool
    {
        return $eventType === 'checkout.session.completed';
    }

    public function handle(mixed $event): Response
    {
        /** @var Session $session */
        $session = $event->data->object;
        $localPaymentId = $session->client_reference_id ?? null;

        if (!$localPaymentId) {
            $this->logger->debug('[Stripe Webhook] Sucesso sem client_reference_id', ['session_id' => $session->id]);
            return new Response('Ignorado: ID local ausente.', Response::HTTP_OK);
        }

        /** @var \App\Bundles\PaymentBundle\Entity\Payment|null $payment */
        $payment = $this->paymentRepository->find($localPaymentId);

        if (!$payment) {
            $this->logger->error('[Stripe Webhook] Pagamento local não encontrado', ['id' => $localPaymentId]);
            return new Response('Pagamento local não encontrado.', Response::HTTP_OK);
        }

        // Se o pagamento já é final (já foi pago ou cancelado), nem mandamos para a fila.
        if ($payment->getStatus()->isFinal()) {
            return new Response('Pagamento já processado anteriormente.', Response::HTTP_OK);
        }

        try {
            // Despachamos apenas a INTENÇÃO de processar. 
            // O Handler cuidará da transação, taxas e persistência.
            $this->bus->dispatch(new ProcessApprovedPaymentMessage(
                $payment->getId(),
                $session->id,
                Gateway::STRIPE,
                $payment->getStatus()
            ));

            return new Response('Evento de aprovação recebido e enfileirado.', Response::HTTP_OK);
            
        } catch (\Throwable $e) {
            $this->logger->critical('[Stripe Webhook] Falha ao enfileirar mensagem', [
                'payment_id' => $payment->getId(),
                'error' => $e->getMessage()
            ]);
            return new Response('Erro ao processar fila.', Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }
}