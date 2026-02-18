<?php

namespace App\Bundles\PaymentBundle\Webhook\Registry;

use App\Bundles\PaymentBundle\Contract\EventHandlerInterface;
use Psr\Log\LoggerInterface;
use Stripe\Event;
use Symfony\Component\DependencyInjection\Attribute\AutowireIterator;
use Symfony\Component\HttpFoundation\Response;

class WebhookRegistry {

    /**
     * @param iterable<EventHandlerInterface> $handlers
     */
    public function __construct(
        #[AutowireIterator(tag: 'webhooks.handler')]
        private iterable $handlers,
        private LoggerInterface $logger
    ) {
    }

    public function processMercadoPagoEvent(array $data): Response
    {
        // O Mercado Pago envia o tipo de evento em 'type' ou 'topic'
        $eventType = $data['type'] ?? $data['topic'] ?? 'unknown';
        
        // Padronizamos um prefixo para o handler do MP não colidir com Stripe
        $mpType = "mercadopago." . $eventType;

        try {
            foreach ($this->handlers as $handler) {
                if ($handler->supports($mpType)) {
                    return $handler->handle($mpType, $data);
                }
            }

            $this->logger->warning('Evento Mercado Pago não suportado', ['type' => $mpType]);
            return new Response('Evento não suportado.', Response::HTTP_OK); // MP exige 200
        } catch (\Throwable $e) {
            $this->logger->error('Erro no webhook Mercado Pago', ['error' => $e->getMessage()]);
            return new Response('Erro interno', Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }

    public function processStripeEvent(Event $event): Response
    {
        try {
            foreach ($this->handlers as $handler) {
                if ($handler->supports($event->type)) {
                    return $handler->handle($event);
                }
            }

            $this->logger->warning('Evento desconhecido', [
                'event_type' => $event->type,
            ]);

            return new Response('Evento não suportado.', Response::HTTP_NOT_IMPLEMENTED);
        } catch (\Throwable $e) {
            $this->logger->error('Erro no webhook Stripe', [
                'error' => $e->getMessage(),
                'event_type' => $event->type,
                'event_id' => $event->id,
            ]);

            return new Response('Erro interno, Message: ' . $e->getMessage(), Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }
}