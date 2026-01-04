<?php

namespace App\Bundles\Plugins\Booking\EventSubscriber;

use App\Bundles\Core\Entity\Notification;
use App\Bundles\Core\Service\NotificationService;
use App\Bundles\Plugins\Booking\Entity\BookingOrder;
use App\Bundles\Plugins\Booking\Service\OrderService;
use App\Event\Order\OrderCanceledEvent;
use App\Event\Order\OrderLifecycleEvent;
use App\Event\Order\OrderUpdatedEvent;
use App\Helper\NumberHelper;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;

/**
 * Orquestra o ciclo de vida de pedidos do plugin Booking.
 * Gerencia notificações e efeitos colaterais (estoque, agenda).
 */
class BookingOrderLifecycleSubscriber implements EventSubscriberInterface
{
    public function __construct(
        private readonly NotificationService $notificationService,
        private readonly OrderService $orderService,
        private readonly UrlGeneratorInterface $urlGenerator
    ) {}

    public static function getSubscribedEvents(): array
    {
        return [
            OrderLifecycleEvent::CREATED => 'onOrderCreated',
            OrderUpdatedEvent::NAME      => 'onOrderUpdated',
            OrderCanceledEvent::NAME     => 'onOrderCanceled',
        ];
    }

    /**
     * Reage à criação de um pedido: Notifica o lojista.
     */
    public function onOrderCreated(OrderLifecycleEvent $event): void
    {
        $order = $event->getOrder();
        if (!$order instanceof BookingOrder) return;

        $workspace = $order->getSeller();
        if (!$workspace) return;

        $this->notificationService->notifyWorkspace(
            $workspace->getId(),
            sprintf('Novo Pedido #%d', $order->getId()),
            sprintf('Você recebeu uma nova reserva de %s no valor de %s.', 
                $order->getCustomerName() ?? 'um cliente',
                NumberHelper::formatToBRL($order->getTotal())
            ),
            Notification::TYPE_SUCCESS,
            $this->generateAdminLink($order)
        );
    }

    /**
     * Reage a atualizações manuais: Notifica o cliente sobre mudanças.
     */
    public function onOrderUpdated(OrderUpdatedEvent $event): void
    {
        $order = $event->getOrder();
        if (!$order instanceof BookingOrder) return;

        $customer = $order->getUser();
        if (!$customer) return;

        $messages = [];
        
        if ($event->getOldStatus() !== $event->getNewStatus()) {
            $messages[] = "Status: " . $event->getNewStatus()->label();
        }

        if ($event->hasFieldChanged('scheduledAt')) {
            $messages[] = "Novo horário: " . $order->getScheduledAt()?->format('d/m H:i');
        }

        if ($event->hasFieldChanged('deliveryAddressText') || $event->hasFieldChanged('pickupAddressText')) {
            $messages[] = "O local de entrega/retirada foi atualizado.";
        }

        if (empty($messages)) return;

        $this->notificationService->notifyUser(
            $customer->getId(),
            "Atualização no Pedido #{$order->getId()}",
            implode(' | ', $messages),
            Notification::TYPE_INFO,
            $this->generateClientLink($order)
        );
    }

    /**
     * Reage ao cancelamento: Devolve estoque e limpa pendências.
     */
    public function onOrderCanceled(OrderCanceledEvent $event): void
    {
        $order = $event->getOrder();
        if (!$order instanceof BookingOrder) return;
        // Regra de Negócio: Devolver itens ao estoque
        $this->orderService->releaseOrderItems($order);
    }

    private function generateClientLink(BookingOrder $order): string
    {
        return $this->urlGenerator->generate($order->getClientDetailRoute(), ['id' => $order->getId()]);
    }

    private function generateAdminLink(BookingOrder $order): string
    {
        return $this->urlGenerator->generate($order->getManagerDetailRoute(), ['id' => $order->getId()]);
    }
}