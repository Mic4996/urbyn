<?php

namespace App\Bundles\Plugins\Booking\EventSubscriber;

use App\Bundles\Plugins\Booking\Entity\BookingOrder;
use App\Bundles\Plugins\Booking\Event\BookingStockEvent;
use App\Event\Order\OrderCanceledEvent;
use Symfony\Component\EventDispatcher\EventDispatcherInterface;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;

/**
 * Escuta eventos de Pedido para gerenciar a reserva de estoque física.
 */
class BookingOrderStockSubscriber implements EventSubscriberInterface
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
        if (!$order instanceof BookingOrder) return;

        // Regra de Negócio: Se o pedido foi cancelado, devolvemos os itens ao estoque
        foreach ($order->getItems() as $orderItem) {
            $item = $orderItem->getItem();
            if (!$item) continue;

            // Disparamos o evento de estoque que o seu outro Subscriber já sabe processar
            // Delta positivo (+) devolve ao estoque
            $this->dispatcher->dispatch(new BookingStockEvent(
                itemId: $item->getId(),
                delta: $orderItem->getQuantity()
            ));
        }
    }
}