<?php

namespace App\Service\Webhook\Handler\Catalog;

use App\Service\Stripe\PriceService;
use App\Service\Webhook\Handler\EventHandlerInterface;
use Psr\Log\LoggerInterface;
use Stripe\Event;
use Symfony\Component\HttpFoundation\Response;

class PriceCreatedHandler implements EventHandlerInterface
{
    public function __construct(
        private readonly PriceService $priceService,
        private readonly LoggerInterface $logger
    ) {}

    public function supports(string $eventType): bool
    {
        return $eventType === 'price.created';
    }

    public function handle(Event $event): Response
    {
        // Obtem o preço do evento
        $price = $event->data->object;

        // Cria o preço no banco de dados
        $result = $this->priceService->createPrice($price);

        $this->logger->info('Preço criado com sucesso!', [
            'price_id' => $result->getPriceId(),
            'product_id' => $result->getProduct()->getProductId(),
            'product_name' => $result->getProduct()->getName(),
        ]);

        return new Response(
            'Preço criado com sucesso!', 
            Response::HTTP_OK
        );
    }
}
