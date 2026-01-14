<?php

namespace App\Bundles\PaymentBundle\Service\Webhook\Stripe;

use App\Bundles\PaymentBundle\Contract\EventHandlerInterface;
use App\Bundles\PaymentBundle\Enum\Gateway;
use App\Bundles\PaymentBundle\Service\Gateway\Stripe\StripeFeeCollectorService;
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
        private readonly StripeFeeCollectorService $feeCollector,
        private readonly PaymentService $paymentService,
        private readonly LoggerInterface $logger
    ) {}

    public function supports(string $eventType): bool
    {
        // Este evento é disparado quando o cliente finaliza o checkout com sucesso
        return $eventType === 'checkout.session.completed';
    }

/*     public function handle(mixed $event): Response
    {
        @var Session $session
        $session = $event->data->object;

        // Passamos o ID do nosso Payment local no 'client_reference_id'
        $paymentId = $session->client_reference_id;

        if (!$paymentId) {
            $this->logger->error('[Webhook] Checkout concluído sem client_reference_id', ['session_id' => $session->id]);
            return new Response('Missing client_reference_id', Response::HTTP_BAD_REQUEST);
        }

        try {
            // Delegamos ao PaymentService a tarefa de marcar como pago e atualizar o pedido
            $this->paymentService->handleSuccessfulPayment($paymentId, $session->id, Gateway::STRIPE->value);
            
            return new Response('Pagamento processado com sucesso.', Response::HTTP_OK);
        } catch (\Throwable $e) {
            $this->logger->error('[Webhook] Erro ao processar pagamento aprovado', [
                'payment_id' => $paymentId,
                'error' => $e->getMessage()
            ]);
            return new Response('Erro ao atualizar banco de dados.', Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    } */


        public function handle(mixed $event): Response
        {
            /** @var Session $session */
            $session = $event->data->object;
            $paymentId = $session->client_reference_id;

            if (!$paymentId) {
                $this->logger->error('[Webhook] Checkout concluído sem client_reference_id', ['session_id' => $session->id]);
                return new Response('Missing client_reference_id', Response::HTTP_BAD_REQUEST);
            }

            try {
                // Marca como pago no banco do Urbyn (Usando o Session ID cs_...)
                $this->paymentService->handleSuccessfulPayment((int)$paymentId, $session->id, Gateway::STRIPE->value);

                // Dispara a coleta de taxas usando o PaymentIntent que está dentro da sessão
                if ($session->payment_intent) {
                    $this->logger->info('[Stripe Webhook] Iniciando coleta de taxas automática pós-checkout.', [
                        'payment_intent_id' => $session->payment_intent
                    ]);
                    
                    // Chamamos o serviço que você já tem pronto
                    $this->feeCollector->collectProcessingFees($session->payment_intent);
                }

                return new Response('Pagamento e taxas processados com sucesso.', Response::HTTP_OK);
            } catch (\Throwable $e) {
                $this->logger->error('[Webhook] Erro ao processar pagamento aprovado', [
                    'payment_id' => $paymentId,
                    'error' => $e->getMessage()
                ]);
                return new Response('Erro interno.', Response::HTTP_INTERNAL_SERVER_ERROR);
            }
        }
    }