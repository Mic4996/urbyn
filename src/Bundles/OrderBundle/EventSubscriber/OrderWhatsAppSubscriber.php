<?php

namespace App\Bundles\OrderBundle\EventSubscriber;

use App\Bundles\Core\Service\Platform\Messaging\WhatsAppService;
use App\Bundles\OrderBundle\Service\AbstractOrderService;
use App\Entity\Abstracts\AbstractOrder;
use App\Event\Order\OrderStatusChangedEvent;
use App\Enum\OrderStatus;
use App\Enum\ActionSource;
use App\Event\Order\OrderCanceledEvent;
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
            OrderCanceledEvent::NAME => ['onCanceled', -10],
        ];
    }

    public function onCanceled(OrderCanceledEvent $event): void
    {
        $order = $event->getOrder();
        
        // Regra de Ouro: Cliente cancelou? Não mandamos nada (ele já sabe).
        if (!$order instanceof AbstractOrder || $event->getSource() === ActionSource::CUSTOMER) return;

        $source = $event->getSource();
        $reason = $event->getReason() ?? "Pedido cancelado automaticamente.";

        // Definimos a frase de contexto para o WhatsApp (Variável {{4}})
        $infoContexto = match ($source) {
            ActionSource::SELLER => "O estabelecimento precisou cancelar seu pedido. Motivo: {$reason}",
            ActionSource::PAYMENT_GATEWAY => "O pagamento não foi identificado a tempo e o pedido foi cancelado automaticamente.",
            ActionSource::SYSTEM => "O pedido expirou e foi cancelado automaticamente. Motivo: {$reason}",
            default => "Seu pedido foi cancelado. Motivo: {$reason}"
        };

        if ($order->getPaymentMethod()->isOnline()) {
            $payment = $this->orderService->getApprovedPayment($order);
            if ($payment && $payment->isPaid()) {
                $infoContexto .= "\n\nO estorno será processado automaticamente através do seu método de pagamento.";
            }
        }

        $this->whatsAppService->sendOrderCanceled($order, $infoContexto);
    }

    public function onStatusChanged(OrderStatusChangedEvent $event): void
    {
        $order = $event->getOrder();
        $newStatus = $event->getNewStatus();

        // Regra de Ouro: No WhatsApp, só notificamos ações que o cliente NÃO fez
        if ($event->getSource() === ActionSource::CUSTOMER) return;

        // O escorregador parou em AWAITING_PAYMENT (Pagamento Online)
        if ($newStatus === OrderStatus::AWAITING_PAYMENT && $order->getPaymentMethod()->isOnline()) {
 
            $payment = $this->orderService->getLatestPayment($order);
            if (!$payment) {
                $this->checkoutLogger->warning("[WhatsApp] Tentativa de enviar cobrança sem pagamento gerado para Pedido #{$order->getId()}");
                return;
            }
            $checkoutUrl = $payment->getCheckoutUrl();
            // Definimos o sufixo baseado no método
            $viaMethod = match (true) {
                $order->getPaymentMethod()->isPix() => 'via Pix',
                $order->getPaymentMethod()->isCreditCard() => 'no Cartão',
                $order->getPaymentMethod()->isTicket() => 'no Boleto',
                default => null
            };
            if ($checkoutUrl === null || $viaMethod === null) {
                $this->checkoutLogger->warning("[WhatsApp] Checkout URL ou Método inválido para Pedido #{$order->getId()}",[
                    'checkout_url' => $checkoutUrl,
                    'viaMethod' => $viaMethod,
                    'payment_method' => $order->getPaymentMethod()?->getLabel()
                ]);
                return;
            }
            $this->whatsAppService->sendOrderConfirmationWithPaymentRequest(
                $order, 
                $checkoutUrl, 
                $viaMethod
            );
            return;
        }

        if ($newStatus === OrderStatus::PAID){
            $this->whatsAppService->sendPaymentConfirmed($order);
            return;
        }

        // Pedido Confirmado
        if ($newStatus === OrderStatus::CONFIRMED) {
            $this->whatsAppService->sendStandardConfirmation($order);
            return;
        }

        // Pedido Pronto para Retirada
        if ($newStatus === OrderStatus::READY) {
            $this->whatsAppService->sendReadyForPickup($order);
            return;
        }

        // Pedido Saiu para Entrega
        if ($newStatus === OrderStatus::DELIVERING) {
            $this->whatsAppService->sendOutForDelivery($order);
            return;
        }
    }

}