<?php

namespace App\Bundles\Plugins\Booking\EventSubscriber;

use App\Bundles\Core\Entity\Notification;
use App\Bundles\Core\Service\NotificationService;
use App\Bundles\Plugins\Booking\Entity\BookingOrder;
use App\Bundles\Plugins\Booking\Service\BookingOrderLinkGenerator;
use App\Enum\ActionSource;
use App\Enum\OrderStatus;
use App\Event\Order\OrderCreatedEvent;
use App\Event\Order\OrderStatusChangedEvent;
use App\Helper\NumberHelper;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;

class BookingOrderSellerNotificationSubscriber implements EventSubscriberInterface
{
    public function __construct(
        private readonly NotificationService $notificationService,
        private readonly BookingOrderLinkGenerator $linkGenerator
    ) {}

    public static function getSubscribedEvents(): array
    {
        return [
            OrderCreatedEvent::NAME       => 'onOrderCreated',
            OrderStatusChangedEvent::NAME => 'onStatusChanged',
        ];
    }

    public function onOrderCreated(OrderCreatedEvent $event): void
    {
        $order = $event->getOrder();
        if (!$order instanceof BookingOrder) return;

        $workspace = $order->getSeller();
        if (!$workspace) return;

        $total = NumberHelper::formatToBRL($order->getTotalCents() / 100);
        
        $this->notificationService->notifyWorkspace(
            $workspace->getId(),
            "Oba! Novo pedido chegando ✨",
            sprintf('%s enviou o Pedido #%d no valor de %s.', $order->getCustomerName() ?? 'Cliente', $order->getId(), $total),
            Notification::TYPE_SUCCESS,
            $this->linkGenerator->generateAdminLink($order)
        );
    }

    public function onStatusChanged(OrderStatusChangedEvent $event): void
    {
        $order = $event->getOrder();
        if (!$order instanceof BookingOrder) return;

        // O lojista só quer saber se o Cliente ou o Pagamento mudaram algo
        if (!in_array($event->getSource(), [ActionSource::CUSTOMER, ActionSource::PAYMENT_GATEWAY])) {
            return;
        }

        $content = $this->getSellerMessage($event->getNewStatus(), $order);
        
        $this->notificationService->notifyWorkspace(
            $order->getSeller()->getId(),
            $content['title'],
            $content['body'],
            $content['type'],
            $this->linkGenerator->generateAdminLink($order)
        );
    }

    private function getSellerMessage(OrderStatus $status, BookingOrder $order): array
    {
        return match ($status) {
            OrderStatus::PAID => [
                'title' => 'Dinheiro no caixa! 💸',
                'body' => "O pagamento do pedido #{$order->getId()} foi confirmado.",
                'type' => Notification::TYPE_SUCCESS
            ],
            OrderStatus::CANCELED => [
                'title' => 'Pedido cancelado 🛑',
                'body' => "O pedido #{$order->getId()} foi cancelado pelo cliente ou sistema.",
                'type' => Notification::TYPE_WARNING
            ],
            default => [
                'title' => "Atualização no Pedido #{$order->getId()}",
                'body' => "O status mudou para: {$status->label()}.",
                'type' => Notification::TYPE_INFO
            ],
        };
    }
}