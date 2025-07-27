<?php

namespace App\Service\Webhook\Handler\Catalog;

use App\Service\Stripe\PriceService;
use App\Service\Webhook\Handler\EventHandlerInterface;
use Psr\Log\LoggerInterface;
use Stripe\Event;
use Symfony\Component\HttpFoundation\Response;

class PriceDeletedHandler implements EventHandlerInterface
{
    public function __construct(
        private readonly PriceService $priceService,
        private readonly LoggerInterface $logger
    ) {}

    public function supports(string $eventType): bool
    {
        return $eventType === 'price.deleted';
    }

    public function handle(Event $event): Response
    {
        // Obtem o preço do evento
        $price = $event->data->object;

        $this->priceService->deletePrice($price);

        $this->logger->info('Preço deletado com sucesso!', [
            'price_id' => $price->id,
            'product_id' => $price->product,
        ]);

        return new Response(
            'Preço deletado com sucesso!', 
            Response::HTTP_OK
        );
    }
}
