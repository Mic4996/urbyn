<?php

namespace App\Bundles\OrderBundle\EventSubscriber;

use App\Bundles\Core\Entity\Notification;
use App\Bundles\Core\Service\NotificationService;
use App\Bundles\OrderBundle\Event\OrderPaymentAttemptFailedEvent;
use App\Bundles\OrderBundle\OrderLinkProvider\OrderLinkRegistry;
use App\Entity\Abstracts\AbstractOrder;
use App\Enum\ActionSource;
use App\Enum\OrderStatus;
use App\Event\Order\OrderCanceledEvent;
use App\Event\Order\OrderFieldsUpdatedEvent;
use App\Event\Order\OrderStatusChangedEvent;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;

class OrderCustomerNotificationSubscriber implements EventSubscriberInterface
{
    public function __construct(
        private readonly NotificationService $notificationService,
        private readonly OrderLinkRegistry $linkRegistry,
    ) {}

    public static function getSubscribedEvents(): array
    {
        return [
            OrderStatusChangedEvent::NAME => 'onStatusChanged',
            OrderFieldsUpdatedEvent::NAME => 'onFieldsUpdated',
            OrderCanceledEvent::NAME => 'onCanceled',
            OrderPaymentAttemptFailedEvent::class => 'onPaymentAttemptFailed'
        ];
    }

    public function onFieldsUpdated(OrderFieldsUpdatedEvent $event): void
    {
        $order = $event->getOrder();
        if (!$order instanceof AbstractOrder || $event->getSource() === ActionSource::CUSTOMER) return;

        $this->notificationService->notifyUser(
            $order->getUser()->getId(),
            $order->getSellerName(),
            sprintf("**Pedido #%s** %s ", $order->getId(), $event->getNote()),
            Notification::TYPE_INFO,
            $this->linkRegistry->getClientLink($order)
        );
    }

    public function onStatusChanged(OrderStatusChangedEvent $event): void
    {
        $order = $event->getOrder();
        if (!$order instanceof AbstractOrder || $event->getSource() === ActionSource::CUSTOMER) return;

        // Passamos o objeto order inteiro para o getMessage ter mais contexto
        $content = $this->getMessage($event->getNewStatus(), $order);
        
        $this->notificationService->notifyUser(
            $order->getUser()->getId(),
            $content['title'],
            $content['body'],
            $content['type'],
            $this->linkRegistry->getClientLink($order)
        );
    }

    private function getMessage(OrderStatus $status, AbstractOrder $order): array 
    { 
        $orderId = $order->getId();
        $seller = $order->getSellerName();
        $paymentMethod = $order->getPaymentMethod();
        $logistic = $order->getDeliveryType();

        return match ($status) {
            OrderStatus::CONFIRMED => [
                'title' => $seller,
                'body' => "Seu **Pedido #$orderId** foi aceito! 🎉 " . 
                    ($paymentMethod->isOnline() 
                        ? "Estamos preparando sua fatura. **Aguarde a notificação de pagamento** que enviaremos em instantes." 
                        : ($logistic->isDelivery() 
                            ? "Já estamos preparando tudo para o envio!" 
                            : "Já estamos preparando tudo para sua retirada!")),
                'type' => Notification::TYPE_SUCCESS
            ],
            OrderStatus::AWAITING_PAYMENT => [
                'title' => $seller,
                'body' => "Fatura disponível! 🧾 Clique para realizar o pagamento do **Pedido #$orderId** via **{$paymentMethod->getLabel()}**.",
                'type' => Notification::TYPE_INFO
            ],
            OrderStatus::PAID => [
                'title' => 'Pagamento Aprovado! 💳',
                'body' => "Obrigado! O pagamento do **Pedido #$orderId** foi recebido por **$seller**.",
                'type' => Notification::TYPE_SUCCESS
            ],
            OrderStatus::PROCESSING => [
                'title' => $seller,
                'body' => "Seu **Pedido #$orderId** entrou em fase de preparo/produção. 🛠️",
                'type' => Notification::TYPE_INFO
            ],
            OrderStatus::READY => [
                'title' => 'Tudo pronto! 🎁',
                'body' => "**$seller** avisou: seu **Pedido #$orderId** já está disponível/pronto.",
                'type' => Notification::TYPE_SUCCESS
            ],
            OrderStatus::CANCELED => [
                'title' => 'Pedido Cancelado',
                'body' => "O **Pedido #$orderId** foi cancelado. Clique para mais detalhes ou suporte. 😔",
                'type' => Notification::TYPE_ERROR
            ],
            OrderStatus::COMPLETED => [
                'title' => 'Pedido Finalizado! ✨',
                'body' => "Obrigado por comprar com **$seller**! Seu **Pedido #$orderId** foi concluído com sucesso. Esperamos te ver em breve!",
                'type' => Notification::TYPE_SUCCESS
            ],
            default => [
                'title' => "Atualização: $seller",
                'body' => "O status do seu **Pedido #$orderId** mudou para: **{$status->label()}**.",
                'type' => Notification::TYPE_INFO
            ],
        };
    }

    public function onCanceled(OrderCanceledEvent $event): void
    {
        $order = $event->getOrder();
        if (!$order instanceof AbstractOrder || $event->getSource() === ActionSource::CUSTOMER) return;

        $source = $event->getSource();
        $customer = $order->getUser();
        $seller = $order->getSellerName();

        // Se o lojista cancelou (ex: falta de estoque)
        if ($source === ActionSource::SELLER && $customer) {
            $this->notificationService->notifyUser(
                $customer->getId(),
                "Puxa, uma notícia não tão boa 😕",
                "Seu pedido **#{$order->getId()}** precisou ser cancelado pelo estabelecimento. Motivo: {$event->getReason()}",
                Notification::TYPE_ERROR,
                $this->linkRegistry->getClientLink($order)
            );
        }

        // Se o sistema cancelou (ex: Pix expirou)
        if ($source === ActionSource::PAYMENT_GATEWAY && $customer) {
            $this->notificationService->notifyUser(
                $customer->getId(),
                "Tempo esgotado! ⏳",
                "O pagamento do seu pedido **#{$order->getId()}** não foi identificado a tempo e ele foi cancelado automaticamente.",
                Notification::TYPE_WARNING,
                $this->linkRegistry->getClientLink($order)
            );
        }

        // SYSTEM: O comando 'urbyn:orders:check-expired'
        if ($source === ActionSource::SYSTEM) {
            $orderId = $order->getId();
            $reason = $event->getReason(); // "Prazo para pagamento expirado" ou "O estabelecimento não confirmou..."

            // Definimos um título amigável baseado no contexto
            $title = $event->getPreviousStatus() === OrderStatus::AWAITING_PAYMENT 
                ? "Pagamento expirado ⏳" 
                : "Pedido expirado ⏰";

            $this->notificationService->notifyUser(
                $customer->getId(),
                $title,
                "O pedido **#{$orderId}** no **{$seller}** foi cancelado automaticamente. Motivo: *{$reason}*",
                Notification::TYPE_WARNING,
                $this->linkRegistry->getClientLink($order)
            );
        }
    }

    public function onPaymentAttemptFailed(OrderPaymentAttemptFailedEvent $event): void
    {
        $order = $event->getOrder();
        $remaining = $event->getAttemptsRemaining();

        $this->notificationService->notifyUser(
            $order->getUser()->getId(),
            'Problema no pagamento ⚠️',
            "Não conseguimos processar seu pagamento. Você ainda tem {$remaining} tentativa(s) antes do cancelamento automático do pedido.",
            Notification::TYPE_WARNING,
            $this->linkRegistry->getClientLink($order)
        );
    }
    
}