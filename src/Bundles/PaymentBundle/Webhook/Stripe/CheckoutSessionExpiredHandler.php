<?php

namespace App\Bundles\PaymentBundle\Webhook\Stripe;

use App\Bundles\PaymentBundle\Contract\EventHandlerInterface;
use App\Bundles\PaymentBundle\Enum\Gateway;
use App\Bundles\PaymentBundle\Message\ProcessExpiredPaymentMessage;
use App\Bundles\PaymentBundle\Repository\PaymentRepository;
use Doctrine\ORM\EntityManagerInterface;
use Psr\Log\LoggerInterface;
use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Messenger\MessageBusInterface;

#[AutoconfigureTag('webhooks.handler')]
class CheckoutSessionExpiredHandler implements EventHandlerInterface
{
    public function __construct(
        private readonly PaymentRepository $paymentRepository,
        private readonly MessageBusInterface $bus,
        private readonly LoggerInterface $logger
    ) {}

    public function supports(string $eventType): bool
    {
        return $eventType === 'checkout.session.expired';
    }

    public function handle(mixed $event): Response
    {
        $session = $event->data->object;
        $localPaymentId = $session->client_reference_id ?? null;

        if (!$localPaymentId) {
            $this->logger->debug('Webhook Stripe: checkout.session.expired sem client_reference_id.', [
                'session_id' => $session->id
            ]);
            return new Response('Ignorado: ID local ausente.', Response::HTTP_OK);
        }

        /** @var \App\Bundles\PaymentBundle\Entity\Payment|null $payment */
        $payment = $this->paymentRepository->find($localPaymentId);

        if (!$payment) {
            $this->logger->debug('Webhook Stripe: checkout.session.expired para pagamento inexistente.', [
                'session_id' => $session->id,
                'local_payment_id' => $localPaymentId
            ]);
            return new Response('Ignorado: Pagamento não encontrado.', Response::HTTP_OK);
        }

        // Se o pagamento já é final (já foi pago ou cancelado), nem mandamos para a fila.
        if ($payment->getStatus()->isFinal()) {
            return new Response('Pagamento já processado anteriormente.', Response::HTTP_OK);
        }

        try {
            // Despacha para o Worker processar o "pós-morte" do pagamento
            $this->bus->dispatch(new ProcessExpiredPaymentMessage(
                $payment->getId(),
                $session->id,
                Gateway::STRIPE
            ));

            return new Response('Evento de expiração enfileirado.', Response::HTTP_OK);

        } catch (\Throwable $e) {
            $this->logger->error('[Stripe Webhook] Erro ao processar expiração.', [
                'payment_id' => $payment->getId(),
                'error' => $e->getMessage()
            ]);
            return new Response('Erro ao processar fila.', Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }
}