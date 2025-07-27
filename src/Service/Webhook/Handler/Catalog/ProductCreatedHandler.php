<?php

namespace App\Service\Webhook\Handler\Catalog;

use App\Service\Stripe\ProductService;
use App\Service\Webhook\Handler\EventHandlerInterface;
use Psr\Log\LoggerInterface;
use Stripe\Event;
use Symfony\Component\HttpFoundation\Response;

class ProductCreatedHandler implements EventHandlerInterface
{
    public function __construct(
        private readonly ProductService $productService,
        private readonly LoggerInterface $logger
    ) {}

    public function supports(string $eventType): bool
    {
        return $eventType === 'product.created';
    }

    public function handle(Event $event): Response
    {
        $stripeProduct = $event->data->object;

        $product = $this->productService->createProduct($stripeProduct);

        $this->logger->info('Produto criado com sucesso!', [
            'product_id' => $product->getProductId(),
            'product_name' => $product->getName(),
        ]);

        return new Response('Produto criado com sucesso!', Response::HTTP_OK);
    }
}
