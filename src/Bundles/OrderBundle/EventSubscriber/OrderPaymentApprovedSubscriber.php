<?php

namespace App\Bundles\OrderBundle\EventSubscriber;

use App\Bundles\OrderBundle\Service\AbstractOrderService;
use App\Bundles\PaymentBundle\Enum\PaymentContextType;
use App\Bundles\PaymentBundle\Event\PaymentApprovedEvent;
use App\Bundles\PaymentBundle\Repository\PaymentRepository;
use App\Entity\Abstracts\AbstractOrder;
use App\Enum\ActionSource;
use App\Enum\OrderStatus;
use App\Repository\AbstractOrderRepository;
use Psr\Log\LoggerInterface;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;

class OrderPaymentApprovedSubscriber implements EventSubscriberInterface
{
    public function __construct(
        private readonly PaymentRepository $paymentRepository,
        private readonly AbstractOrderRepository $orderRepository,
        private readonly AbstractOrderService $orderService,
        private readonly LoggerInterface $logger
    ) {}

    public static function getSubscribedEvents(): array
    {
        return [
            PaymentApprovedEvent::class => 'onPaymentApproved',
        ];
    }

    public function onPaymentApproved(PaymentApprovedEvent $event): void
    {
        if (!$event->getPaymentId()) {
            $this->logger->warning('[OrderPaymentApprovedSubscriber] Evento sem ID de pagamento.');
            return;
        }

        $payment = $this->paymentRepository->find($event->getPaymentId());
        if (!$payment) {
            $this->logger->warning('[OrderPaymentApprovedSubscriber] Pagamento não encontrado.', [
                'payment_id' => $event->getPaymentId()
            ]);
            return;
        }

        // Só prosseguimos se este pagamento for realmente de um pedido
        if ($payment->getContextType() !== PaymentContextType::ORDER) {
            return;
        }

        /** @var AbstractOrder|null $order */
        $order = $this->orderRepository->find($payment->getContextId());

        // Só atualizamos se o pedido existir e não estiver pago/finalizado
        if ($order && !$order->getStatus()->isFinalized() && $order->getStatus() !== OrderStatus::PAID) {
            $this->orderService->updateStatus(
                $order, 
                OrderStatus::PAID, 
                ActionSource::PAYMENT_GATEWAY
            );
        }
    }
}