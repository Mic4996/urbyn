<?php

namespace App\Bundles\PaymentBundle\Service\Webhook\Stripe;

use App\Bundles\PaymentBundle\Contract\EventHandlerInterface;
use App\Bundles\PaymentBundle\Enum\Gateway;
use App\Bundles\PaymentBundle\Service\PaymentService;
use Psr\Log\LoggerInterface;
use Stripe\Event;
use Stripe\Checkout\Session;
use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;
use Symfony\Component\HttpFoundation\Response;

#[AutoconfigureTag('webhooks.handler')]
class CheckoutSessionCompletedHandler implements EventHandlerInterface
{
    public function __construct(
        private readonly PaymentService $paymentService,
        private readonly LoggerInterface $logger
    ) {}

    public function supports(string $eventType): bool
    {
        // Este evento é disparado quando o cliente finaliza o checkout com sucesso
        return $eventType === 'checkout.session.completed';
    }

    public function handle(mixed $event): Response
    {
        /** @var Session $session */
        $session = $event->data->object;

        // Passamos o ID do nosso Payment local no 'client_reference_id'
        $paymentId = $session->client_reference_id;

        if (!$paymentId) {
            $this->logger->error('[Webhook] Checkout concluído sem client_reference_id', ['payment_id' => $session->payment_intent]);
            return new Response('Missing client_reference_id', Response::HTTP_BAD_REQUEST);
        }

        try {
            // Delegamos ao PaymentService a tarefa de marcar como pago e atualizar o pedido
            $this->paymentService->handleSuccessfulPayment($paymentId, $session->payment_intent, Gateway::STRIPE->value);
            
            return new Response('Pagamento processado com sucesso.', Response::HTTP_OK);
        } catch (\Throwable $e) {
            $this->logger->error('[Webhook] Erro ao processar pagamento aprovado', [
                'payment_id' => $paymentId,
                'error' => $e->getMessage()
            ]);
            return new Response('Erro ao atualizar banco de dados.', Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }
}