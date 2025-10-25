<?php
/**
 * @deprecated since payment-bundle 2.0, use WebhookHandlerInterface and specific handlers instead.
 */
namespace App\Service\Webhook;

use App\Service\Webhook\Handler\EventHandlerInterface;
use Psr\Log\LoggerInterface;
use Stripe\Event;
use Symfony\Component\HttpFoundation\Response;

class WebhookRegistry {

    /**
     * @param EventHandlerInterface[] $handlers
     */
    public function __construct(
        private iterable $handlers,
        private LoggerInterface $logger
    ) {
        @trigger_error(
            sprintf(
                '%s is deprecated since payment-bundle 2.0. Use WebhookHandlerInterface instead.',
                __CLASS__
            ),
            E_USER_DEPRECATED
        );
    }

    public function processEvent(Event $event): Response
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

            return new Response('Erro interno', Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }
}