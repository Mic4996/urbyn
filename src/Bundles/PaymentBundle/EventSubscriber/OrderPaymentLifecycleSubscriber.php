<?php

namespace App\Bundles\PaymentBundle\EventSubscriber;

use App\Bundles\PaymentBundle\Entity\Payment;
use App\Bundles\PaymentBundle\Event\PaymentApprovedEvent;
use App\Bundles\PaymentBundle\Event\PaymentExpiredEvent;
use App\Bundles\PaymentBundle\Enum\PaymentContextType;
use App\Bundles\PaymentBundle\Event\PaymentCanceledEvent;
use App\Bundles\PaymentBundle\Event\PaymentRefundedEvent;
use App\Bundles\PaymentBundle\Repository\PaymentRepository;
use App\Bundles\PaymentBundle\Service\Gateway\MercadoPago\MercadoPagoPaymentService;
use App\Bundles\PaymentBundle\Service\Gateway\Stripe\StripePaymentService;
use App\Bundles\PaymentBundle\Service\PaymentRefundService;
use App\Bundles\PaymentBundle\Service\Processor\OrderPaymentProcessor;
use Psr\Log\LoggerInterface;
use RuntimeException;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;

class OrderPaymentLifecycleSubscriber implements EventSubscriberInterface
{
    public function __construct(
        private readonly StripePaymentService $stripePaymentService,
        private readonly MercadoPagoPaymentService $mercadoPagoPaymentService,
        private readonly OrderPaymentProcessor $orderPaymentProcessor,
        private readonly PaymentRefundService $paymentRefundService,
        private readonly PaymentRepository $paymentRepository,
        private readonly LoggerInterface $logger
    ) {}

    public static function getSubscribedEvents(): array
    {
        return [
            PaymentApprovedEvent::class => 'onApproved',
            PaymentExpiredEvent::class => 'onExpired',
            PaymentCanceledEvent::class => 'onCanceled',
            PaymentRefundedEvent::class => 'onRefunded'
        ];
    }

    public function onApproved(PaymentApprovedEvent $event): void
    {
        // Só agimos se o contexto for ORDER
        if ($event->getContextType() !== PaymentContextType::ORDER) {
            return;
        }

        if (!$event->getPaymentId()) {
            $this->logger->debug('[OrderLifecycleSubscriber] Evento de aprovação sem ID de pagamento',
                ['event' => $event]
            );
            throw new RuntimeException('Evento de aprovação sem ID de pagamento');
        }

        // Se algo der errado lá dentro, o throw de lá vai travar a transação aqui
        $payment = match(true) {
            $event->getGateway()->isStripe() => $this->stripePaymentService->syncAndValidatePayment($event->getGatewayId()),
            $event->getGateway()->isMercadoPago() => $this->mercadoPagoPaymentService->syncAndValidatePayment($event->getGatewayId()),
            default => null
        };

        if ($payment && $payment->getOrder()) {
            $this->orderPaymentProcessor->process($payment->getOrder(), $event);
        }
    }

    public function onCanceled(PaymentCanceledEvent $event): void
    {
        if ($event->getContextType() !== PaymentContextType::ORDER) {
            return;
        }

        /** @var Payment|null $payment */
        $payment = $this->paymentRepository->find($event->getPaymentId());

        if ($payment && $payment->getOrder()) {
            $this->orderPaymentProcessor->process($payment->getOrder(), $event);
        }
    }

    public function onExpired(PaymentExpiredEvent $event): void
    {
        if ($event->getContextType() !== PaymentContextType::ORDER) {
            return;
        }

        /** @var Payment|null $payment */
        $payment = $this->paymentRepository->find($event->getPaymentId());

        if ($payment && $payment->getOrder()) {
            // O processador já tem a lógica de tentativas (max_attempts)
            // Se ainda houver tentativas, ele avisa o user. Se não, cancela a Order.
            $this->orderPaymentProcessor->process($payment->getOrder(), $event);
        }
    }

    public function onRefunded(PaymentRefundedEvent $event): void
    {
        if ($event->getContextType() !== PaymentContextType::ORDER) {
            return;
        }

        /** @var Payment|null $payment */
        $payment = $this->paymentRepository->find($event->getPaymentId());

        $order = $payment->getOrder();
        if ($payment && $order) {
            $this->logger->info("[OrderPaymentLifecycleSubscriber] Processando ESTORNO para o pedido #{$order->getId()}");

            // Verificamos se o pedido era online
            if (!$order->getPaymentFlow()?->isOnline()) {
                $this->logger->debug("[OrderPaymentLifecycleSubscriber] Pedido #{$order->getId()} não tinha o fluxo de pagamento online, ignorando estorno.", [
                    'order_id' => $order->getId(),
                    'payment_id' => $event->getPaymentId()
                ]);
                return;
            }
 
            if (!$payment->isPaid()) {
                $this->logger->warning("[OrderPaymentLifecycleSubscriber] Pedido #{$order->getId()} não possui pagamento aprovado para estornar.", [
                    'order_id' => $order->getId(),
                    'payment_id' => $event->getPaymentId()
                ]);
                throw new RuntimeException("Tentativa de estorno em pagamento não aprovado para o pedido #{$order->getId()}");
            }

            $refunded = $this->paymentRefundService->refund(
                $payment,
                $event->getReason(),
                $event->getActionSource()
            );

            if (!$refunded) {
                $this->logger->error("[OrderPaymentLifecycleSubscriber] Falha ao processar estorno para o pedido #{$order->getId()}.", [
                    'order_id' => $order->getId(),
                    'payment_id' => $event->getPaymentId()
                ]);
                throw new RuntimeException("Falha ao processar estorno para o pedido #{$order->getId()}");
            }
            
            // Chamamos o handleFailure diretamente para encerrar o pedido.
            $this->orderPaymentProcessor->handleFailure(
                $order, 
                $event, 
                "Pagamento estornado via " . $event->getGateway()->getLabel(),
                "Seu pagamento para o pedido #{$order->getId()} foi estornado e o pedido foi cancelado. O valor será devolvido conforme as regras do seu banco."
            );
        }
    }

}