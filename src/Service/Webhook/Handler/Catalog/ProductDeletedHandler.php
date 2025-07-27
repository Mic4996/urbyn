<?php

namespace App\Service\Webhook\Handler\Catalog;

use App\Service\Stripe\ProductService;
use App\Service\Webhook\Handler\EventHandlerInterface;
use Psr\Log\LoggerInterface;
use Stripe\Event;
use Symfony\Component\HttpFoundation\Response;

class ProductDeletedHandler implements EventHandlerInterface
{
    public function __construct(
        private readonly ProductService $productService,
        private readonly LoggerInterface $logger
    ) {}

    public function supports(string $eventType): bool
    {
        return $eventType === 'product.deleted';
    }

    public function handle(Event $event): Response
    {
        $stripeProduct = $event->data->object;

        $this->productService->deleteProduct($stripeProduct);

        $this->logger->info('Produto deletado com sucesso!', [
            'product_id' => $stripeProduct->id,
            'product_name' => $stripeProduct->name,
        ]);

        return new Response(
            'Produto deletado com sucesso!', 
            Response::HTTP_OK
        );
    }
}
