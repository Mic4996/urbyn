<?php

namespace App\Bundles\PaymentBundle\Service\Webhook\Stripe;

use App\Bundles\PaymentBundle\Contract\EventHandlerInterface;
use App\Bundles\PaymentBundle\Service\Gateway\Stripe\StripeFeeCollectorService;
use Psr\Log\LoggerInterface;
use Stripe\PaymentIntent;
use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;
use Symfony\Component\HttpFoundation\Response;

#[AutoconfigureTag('webhooks.handler')]
class PaymentIntentSucceededHandler implements EventHandlerInterface
{
    public function __construct(
        private readonly StripeFeeCollectorService $feeCollector,
        private readonly LoggerInterface $logger
    ) {}

    public function supports(string $eventType): bool
    {
        // Este evento garante que o dinheiro já foi processado e está pronto para o Reversal
        return $eventType === 'payment_intent.succeeded';
    }

    public function handle(mixed $event): Response
    {
        /** @var PaymentIntent $paymentIntent */
        $paymentIntent = $event->data->object;

        try {
            $this->logger->info('[Stripe Webhook] Iniciando coleta de taxas automática.', [
                'payment_intent_id' => $paymentIntent->id
            ]);

            // Chama o serviço de coleta que já salva no banco e faz o Reversal
            $this->feeCollector->collectProcessingFees($paymentIntent->id);

            return new Response('Coleta de taxas processada.', Response::HTTP_OK);
        } catch (\Throwable $e) {
            $this->logger->error('[Stripe Webhook] Erro ao coletar taxas no Handler', [
                'payment_intent_id' => $paymentIntent->id,
                'error' => $e->getMessage()
            ]);
            
            // Retornamos 200 mesmo em erro de coleta para o Stripe não ficar tentando reenviar 
            // o webhook infinitamente (já que o pagamento em si foi um sucesso).
            return new Response('Erro interno na coleta, mas pagamento aceito.', Response::HTTP_OK);
        }
    }
}