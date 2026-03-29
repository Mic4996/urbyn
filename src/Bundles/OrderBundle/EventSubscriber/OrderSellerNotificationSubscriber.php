<?php

namespace App\Bundles\OrderBundle\EventSubscriber;

use App\Bundles\Core\Entity\Notification;
use App\Bundles\Core\Service\NotificationService;
use App\Bundles\OrderBundle\OrderLinkProvider\OrderLinkRegistry;
use App\Entity\Abstracts\AbstractOrder;
use App\Enum\ActionSource;
use App\Enum\OrderStatus;
use App\Event\Order\OrderCanceledEvent;
use App\Event\Order\OrderCreatedEvent;
use App\Event\Order\OrderFieldsUpdatedEvent;
use App\Event\Order\OrderStatusChangedEvent;
use App\Helper\NumberHelper;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;

class OrderSellerNotificationSubscriber implements EventSubscriberInterface
{
    public function __construct(
        private readonly NotificationService $notificationService,
        private readonly OrderLinkRegistry $linkRegistry
    ) {}

    public static function getSubscribedEvents(): array
    {
        return [
            OrderCreatedEvent::NAME       => 'onOrderCreated',
            OrderCanceledEvent::NAME     => 'onCanceled',
            OrderStatusChangedEvent::NAME => 'onStatusChanged',
            OrderFieldsUpdatedEvent::NAME => 'onFieldsUpdated',
        ];
    }

    public function onFieldsUpdated(OrderFieldsUpdatedEvent $event): void
    {
        $order = $event->getOrder();
        if (!$order instanceof AbstractOrder || $event->getSource() === ActionSource::SELLER) return;

        $workspace = $order->getSeller();
        if (!$workspace) return;

        $this->notificationService->notifyWorkspace(
            $workspace->getId(),
            "Pedido #{$order->getId()} atualizado 🛠️",
            sprintf("O cliente atualizou o pedido #%s: %s", $order->getId(), $event->getNote()),
            Notification::TYPE_INFO,
            $this->linkRegistry->getAdminLink($order)
        );
    }

    public function onCanceled(OrderCanceledEvent $event): void
    {
        $order = $event->getOrder();
        // Somente interessam ao lojista cancelamentos que NÃO foram feitos por ele mesmo
        if (!$order instanceof AbstractOrder || $event->getSource() === ActionSource::SELLER) return;

        $workspace = $order->getSeller();
        if (!$workspace) return;

        $source = $event->getSource();
        $orderId = $order->getId();

        // Cancelamento pelo Cron (SYSTEM)
        if ($source === ActionSource::SYSTEM) {
            $previousStatus = $event->getPreviousStatus();
            
            if ($previousStatus === OrderStatus::AWAITING_PAYMENT) {
                // O lojista não tem culpa, o cliente que não pagou
                $title = "Pagamento não realizado 💸";
                $message = "O pedido #{$orderId} foi cancelado automaticamente porque o prazo de pagamento do cliente expirou.";
                $type = Notification::TYPE_WARNING;
            } else {
                // O lojista esqueceu de confirmar (Pedido Perdido)
                $title = "Pedido Expirado ⏰";
                $message = "O pedido #{$orderId} foi cancelado por falta de confirmação dentro do horário agendado/estimado.";
                $type = Notification::TYPE_ERROR;
            }

            $this->notificationService->notifyWorkspace(
                $workspace->getId(),
                $title,
                $message,
                $type,
                $this->linkRegistry->getAdminLink($order)
            );
            return;
        }

        // Se o sistema cancelou (ex: Pix expirou)
        if ($source === ActionSource::PAYMENT_GATEWAY) {
            $this->notificationService->notifyWorkspace(
                $workspace->getId(),
                "Pagamento não identificado 💸",
                "O pedido **#{$order->getId()}** foi cancelado automaticamente porque o prazo de pagamento expirou sem confirmação do gateway.",
                Notification::TYPE_WARNING,
                $this->linkRegistry->getAdminLink($order)
            );
        }
    }

    public function onOrderCreated(OrderCreatedEvent $event): void
    {
        $order = $event->getOrder();
        if (!$order instanceof AbstractOrder) return;

        $workspace = $order->getSeller();
        if (!$workspace) return;

        $total = NumberHelper::formatToBRL($order->getTotalCents() / 100);
        
        $this->notificationService->notifyWorkspace(
            $workspace->getId(),
            "Oba! Novo pedido chegando ✨",
            sprintf('%s enviou o Pedido #%d no valor de %s.', $order->getCustomerName() ?? 'Cliente', $order->getId(), $total),
            Notification::TYPE_SUCCESS,
            $this->linkRegistry->getAdminLink($order)
        );
    }

    public function onStatusChanged(OrderStatusChangedEvent $event): void
    {
        $order = $event->getOrder();
        if (!$order instanceof AbstractOrder) return;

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
            $this->linkRegistry->getAdminLink($order)
        );
    }

    private function getSellerMessage(OrderStatus $status, AbstractOrder $order): array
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