<?php

namespace App\Bundles\OrderBundle\EventSubscriber;

use App\Bundles\OrderBundle\Entity\Interface\StockableItemInterface;
use App\Event\Order\OrderCanceledEvent;
use App\Event\StockAdjustmentEvent;
use Symfony\Component\EventDispatcher\EventDispatcherInterface;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;

class OrderStockSubscriber implements EventSubscriberInterface
{
    public function __construct(
        private readonly EventDispatcherInterface $dispatcher
    ) {}

    public static function getSubscribedEvents(): array
    {
        return [
            OrderCanceledEvent::NAME => 'onOrderCanceled',
        ];
    }

    public function onOrderCanceled(OrderCanceledEvent $event): void
    {
        $order = $event->getOrder();

        // Verificamos se os itens do pedido implementam a interface de estoque
        foreach ($order->getItems() as $orderItem) {
            if ($orderItem instanceof StockableItemInterface && $orderItem->getStockReferenceId() !== null) {
                // Devolvemos ao estoque disparando o evento
                $this->dispatcher->dispatch(new StockAdjustmentEvent(
                    itemId: $orderItem->getStockReferenceId(),
                    delta: $orderItem->getQuantity()
                ));
            }
        }
    }
}