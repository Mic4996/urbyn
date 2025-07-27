<?php

namespace App\Service\Webhook\Handler\Catalog;

use App\Service\Stripe\ProductService;
use App\Service\Webhook\Handler\EventHandlerInterface;
use Psr\Log\LoggerInterface;
use Stripe\Event;
use Symfony\Component\HttpFoundation\Response;

class ProductUpdatedHandler implements EventHandlerInterface
{
    public function __construct(
        private readonly ProductService $productService,
        private readonly LoggerInterface $logger
    ) {}

    public function supports(string $eventType): bool
    {
        return $eventType === 'product.updated';
    }

    public function handle(Event $event): Response
    {
        $stripeProduct = $event->data->object;

        $result = $this->productService->updateProduct($stripeProduct);
        $this->logger->info('Produto atualizado com sucesso!', [
            'product_id' => $result->getProductId(),
            'product_name' => $result->getName(),
        ]);

        return new Response(
            'Produto atualizado com sucesso!', 
            Response::HTTP_OK
        );
    }
}
