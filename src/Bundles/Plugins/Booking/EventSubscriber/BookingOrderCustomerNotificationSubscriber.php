<?php

namespace App\Bundles\Plugins\Booking\EventSubscriber;

use App\Bundles\Core\Entity\Notification;
use App\Bundles\Core\Service\NotificationService;
use App\Bundles\Plugins\Booking\Entity\BookingOrder;
use App\Bundles\Plugins\Booking\Service\BookingOrderLinkGenerator;
use App\Enum\ActionSource;
use App\Enum\OrderChangeField;
use App\Enum\OrderStatus;
use App\Event\Order\OrderCanceledEvent;
use App\Event\Order\OrderFieldsUpdatedEvent;
use App\Event\Order\OrderStatusChangedEvent;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;

class BookingOrderCustomerNotificationSubscriber implements EventSubscriberInterface
{
    public function __construct(
        private readonly NotificationService $notificationService,
        private readonly BookingOrderLinkGenerator $linkGenerator
    ) {}

    public static function getSubscribedEvents(): array
    {
        return [
            OrderStatusChangedEvent::NAME => 'onStatusChanged',
            OrderFieldsUpdatedEvent::NAME => 'onFieldsUpdated',
            OrderCanceledEvent::NAME => 'onCanceled',
        ];
    }

    public function onFieldsUpdated(OrderFieldsUpdatedEvent $event): void
    {
        $order = $event->getOrder();
        if (!$order instanceof BookingOrder || $event->getSource() === ActionSource::CUSTOMER) return;
        // --- NOTIFICAÇÃO AMIGÁVEL AO CLIENTE ---
        $customer = $order->getUser();
        $changes = [];

        if ($event->hasFieldChanged(OrderChangeField::PAYMENT_FLOW)) {
            $changes[] = "o fluxo de pagamento foi atualizado para " . $order->getPaymentFlow()?->getLabel() . " 💳";
        }

        if ($event->hasFieldChanged(OrderChangeField::PAYMENT_METHOD)) {
            $changes[] = "o método de pagamento foi atualizado para " . $order->getPaymentMethod()?->getLabel() . " 💳";
        }

        if ($event->hasFieldChanged(OrderChangeField::LOGISTICS)) {
            $changes[] = "o tipo de recebimento mudou para " . $order->getDeliveryType()?->getLabel() . " 🚚";
        }

        if ($event->hasFieldChanged(OrderChangeField::ADJUSTMENTS)) {
            $changes[] = "um ajuste financeiro foi aplicado ao seu pedido 💰";
        }

        if (empty($changes)) return;

        $title = "Ajuste no seu pedido #{$order->getId()} 📝";
        $body = "Passando para avisar que " . implode(', e ', $changes) . ". Qualquer dúvida, fale conosco!";

        $this->notificationService->notifyUser(
            $customer->getId(),
            $title,
            $body,
            Notification::TYPE_INFO,
            $this->linkGenerator->generateClientLink($order)
        );
    }

    public function onStatusChanged(OrderStatusChangedEvent $event): void
    {
        $order = $event->getOrder();
        if (!$order instanceof BookingOrder || $event->getSource() === ActionSource::CUSTOMER) return;

        $content = $this->getMessage($event->getNewStatus(), (string)$order->getId());
        
        $this->notificationService->notifyUser(
            $order->getUser()->getId(),
            $content['title'],
            $content['body'],
            $content['type'],
            $this->linkGenerator->generateClientLink($order)
        );
    }

    public function onCanceled(OrderCanceledEvent $event): void
    {
        $order = $event->getOrder();
        if (!$order instanceof BookingOrder || $event->getSource() === ActionSource::CUSTOMER) return;

        $source = $event->getSource();
        $customer = $order->getUser();

        // Se o lojista cancelou (ex: falta de estoque)
        if ($source === ActionSource::SELLER && $customer) {
            $this->notificationService->notifyUser(
                $customer->getId(),
                "Puxa, uma notícia não tão boa 😕",
                "Seu pedido #{$order->getId()} precisou ser cancelado pelo estabelecimento. Motivo: {$event->getReason()}",
                Notification::TYPE_ERROR,
                $this->linkGenerator->generateClientLink($order)
            );
        }

        // Se o sistema cancelou (ex: Pix expirou)
        if ($source === ActionSource::PAYMENT_GATEWAY && $customer) {
            $this->notificationService->notifyUser(
                $customer->getId(),
                "Tempo esgotado! ⏳",
                "O pagamento do seu pedido #{$order->getId()} não foi identificado a tempo e ele foi cancelado automaticamente.",
                Notification::TYPE_WARNING,
                $this->linkGenerator->generateClientLink($order)
            );
        }
    }
    
    private function getMessage(OrderStatus $status, string $orderId): array { 
        return match ($status) {
            OrderStatus::CONFIRMED => [
                'title' => 'Tudo certo! 🎉',
                'body' => 'O estabelecimento confirmou seu pedido. Agora é só aguardar o próximo passo.',
                'type' => Notification::TYPE_SUCCESS
            ],
            OrderStatus::PAID => [
                'title' => 'Pagamento recebido! 💳',
                'body' => 'Obrigado! Já identificamos seu pagamento e o pedido #' . $orderId . ' seguirá o fluxo.',
                'type' => Notification::TYPE_SUCCESS
            ],
            OrderStatus::PROCESSING => [
                'title' => 'Mãos à obra! 🛠️',
                'body' => 'Seu pedido #' . $orderId . ' entrou em produção/preparo agora mesmo.',
                'type' => Notification::TYPE_INFO
            ],
            OrderStatus::READY => [
                'title' => 'Está pronto! 🎁',
                'body' => 'Boas notícias: seu pedido já está prontinho te esperando.',
                'type' => Notification::TYPE_SUCCESS
            ],
            OrderStatus::CANCELED => [
                'title' => 'Pedido cancelado 😔',
                'body' => 'Houve um cancelamento no seu pedido. Se tiver dúvidas, chame a gente!',
                'type' => Notification::TYPE_ERROR
            ],
            default => [
                'title' => 'Novidade no pedido!',
                'body' => "Seu pedido mudou para: {$status->label()}.",
                'type' => Notification::TYPE_INFO
            ],
        };
     }
}