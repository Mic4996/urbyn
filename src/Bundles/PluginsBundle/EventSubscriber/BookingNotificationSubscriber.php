<?php

namespace App\Bundles\PluginsBundle\EventSubscriber;

use App\Bundles\CoreBundle\Entity\Notification;
use App\Bundles\CoreBundle\Service\NotificationService;
use App\Bundles\PluginsBundle\Entity\Booking\BookingOrder;
use App\Bundles\PluginsBundle\Event\Booking\BookingOrderCreatedEvent;
use App\Event\Order\OrderUpdatedEvent;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;

class BookingNotificationSubscriber implements EventSubscriberInterface
{
    public function __construct(
        private readonly NotificationService $notificationService,
        private readonly UrlGeneratorInterface $urlGenerator
    ) {}

    public static function getSubscribedEvents(): array
    {
        return [
            BookingOrderCreatedEvent::NAME => 'onOrderCreated',
            OrderUpdatedEvent::NAME => 'onOrderUpdated',
        ];
    }

    public function onOrderUpdated(OrderUpdatedEvent $event): void
    {
        // Validação de suporte: Se não for do meu plugin, eu ignoro.
        if (!$event->isContext('booking')) {
            return;
        }

        $order = $event->getOrder();
        $customer = $order->getUser();

        if (!$customer) return;

        $messages = [];
        
        // Se mudou o status
        if ($event->getOldStatus() !== $event->getNewStatus()) {
            $messages[] = "Status: " . $event->getNewStatus()->label();
        }

        // Se mudou o horário
        if ($event->hasFieldChanged('scheduledAt')) {
            $messages[] = "Novo horário de entrega/retirada: " . $order->getScheduledAt()?->format('d/m H:i');
        }

        // Se mudou o endereço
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

    private function generateClientLink(BookingOrder $order): string
    {
        return $this->urlGenerator->generate('user.purchases.details', [
            'id' => $order->getId()
        ]);
    }

    public function onOrderCreated(BookingOrderCreatedEvent $event): void
    {
        $order = $event->getOrder();
        $workspace = $order->getCatalog()?->getWorkspace();

        if (!$workspace) {
            return;
        }

        $title = sprintf('Novo Pedido #%d', $order->getId());
        $message = sprintf(
            'Você recebeu uma nova reserva de %s no valor de %s.',
            $order->getCustomerName() ?? 'um cliente',
            number_format($order->getTotal(), 2, ',', '.')
        );

        // Disparamos a notificação para o Workspace
        $this->notificationService->notifyWorkspace(
            $workspace->getId(),
            $title,
            $message,
            Notification::TYPE_SUCCESS,
            $this->generateClientLink($order)
        );
    }
}