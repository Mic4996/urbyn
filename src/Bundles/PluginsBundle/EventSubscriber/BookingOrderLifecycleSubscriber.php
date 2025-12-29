<?php

namespace App\Bundles\PluginsBundle\EventSubscriber;

use App\Bundles\CoreBundle\Entity\Notification;
use App\Bundles\CoreBundle\Service\NotificationService;
use App\Bundles\PluginsBundle\Entity\Booking\BookingOrder;
use App\Bundles\PluginsBundle\Service\Booking\OrderService;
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
        if (!$event->isContext('booking')) return;

        $order = $event->getOrder();
        $workspace = $order->getSeller(); // Usando o seller do AbstractOrder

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
        if (!$event->isContext('booking')) return;

        $order = $event->getOrder();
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
        if (!$event->isContext('booking')) return;

        $order = $event->getOrder();
        
        if ($order instanceof BookingOrder) {
            // Regra de Negócio: Devolver itens ao estoque
            $this->orderService->releaseOrderItems($order);
            
            /* // Notificar cliente sobre o cancelamento
            if ($customer = $order->getUser()) {
                $this->notificationService->notifyUser(
                    $customer->getId(),
                    "Pedido #{$order->getId()} Cancelado",
                    "Seu pedido foi cancelado com sucesso e os itens retornaram ao catálogo.",
                    Notification::TYPE_DANGER,
                    $this->generateClientLink($order)
                );
            } */
        }
    }

    private function generateClientLink(BookingOrder $order): string
    {
        return $this->urlGenerator->generate('user.purchases.details', ['id' => $order->getId()]);
    }

    private function generateAdminLink(BookingOrder $order): string
    {
        // Link para o lojista gerenciar o pedido no painel Urbyn
        return $this->urlGenerator->generate('booking_manager.orders.details', ['id' => $order->getId()]);
    }
}