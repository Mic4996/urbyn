<?php

namespace App\Bundles\OrderBundle\EventSubscriber;

use App\Bundles\Core\Service\Platform\Messaging\WhatsAppService;
use App\Bundles\OrderBundle\Service\AbstractOrderService;
use App\Entity\Abstracts\AbstractOrder;
use App\Event\Order\OrderStatusChangedEvent;
use App\Enum\OrderStatus;
use App\Enum\ActionSource;
use Psr\Log\LoggerInterface;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;

class OrderWhatsAppSubscriber implements EventSubscriberInterface
{
    public function __construct(
        private readonly WhatsAppService $whatsAppService,
        private readonly AbstractOrderService $orderService,
        private readonly LoggerInterface $checkoutLogger
    ) {}

    public static function getSubscribedEvents(): array
    {
        return [
            // Prioridade -10 para garantir que rode DEPOIS da geração do pagamento
            OrderStatusChangedEvent::NAME => ['onStatusChanged', -10],
            //OrderCanceledEvent::NAME => ['onCanceled', -10],
        ];
    }

    public function onStatusChanged(OrderStatusChangedEvent $event): void
    {
        $order = $event->getOrder();
        $newStatus = $event->getNewStatus();

        // Regra de Ouro: No WhatsApp, só notificamos ações que o cliente NÃO fez
        if ($event->getSource() === ActionSource::CUSTOMER) return;

        // O escorregador parou em AWAITING_PAYMENT (Pagamento Online)
        if ($newStatus === OrderStatus::AWAITING_PAYMENT && $order->getPaymentMethod()->isOnline()) {
            $this->handleOnlinePaymentNotification($order);
            return;
        }

        // Pedido Confirmado
        if ($newStatus === OrderStatus::CONFIRMED) {
            $this->whatsAppService->sendStandardConfirmation($order);
            return;
        }
    }

    private function handleOnlinePaymentNotification(AbstractOrder $order): void
    {
        $payment = $this->orderService->getLatestPayment($order);
        if (!$payment) {
            $this->checkoutLogger->warning("[WhatsApp] Tentativa de enviar cobrança sem pagamento gerado para Pedido #{$order->getId()}");
            return;
        }

        $user = $order->getUser();
        $method = $order->getPaymentMethod();
        
        // Dados comuns para os templates
        $to = $user->getPhone();
        $amount = $order->getTotalWithAdjustments();
        $customerName = $user->getFirstName();
        $orderId = (string) $order->getId();
        $sellerName = $order->getSellerName();
        $checkoutUrl = $payment->getCheckoutUrl();
        $orderHash = (string) $order->getId();

        try {
            if ($method->isPix()) {
                $this->whatsAppService->sendDetailedPixRequest($order, $checkoutUrl);
                //$this->whatsAppService->sendPaymentPix($to, $amount, $customerName, $orderId, $sellerName, $checkoutUrl, $orderHash);
            } elseif ($method->isTicket()) {
                $this->whatsAppService->sendPaymentBoleto($to, $amount, $customerName, $orderId, $sellerName, $checkoutUrl, $orderHash);
            } elseif ($method->isCreditCard()) {
                $this->whatsAppService->sendPaymentCard($to, $amount, $customerName, $orderId, $sellerName, $orderHash, $checkoutUrl);
            }
        } catch (\Exception $e) {
            $this->checkoutLogger->error("[WhatsApp] Falha ao enviar template de pagamento: " . $e->getMessage());
        }
    }
}