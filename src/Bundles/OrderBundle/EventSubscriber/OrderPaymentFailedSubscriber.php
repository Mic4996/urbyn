<?php

namespace App\Bundles\OrderBundle\EventSubscriber;

use App\Bundles\PaymentBundle\Enum\PaymentContextType;
use App\Bundles\PaymentBundle\Event\PaymentFailedEvent;
use App\Bundles\PaymentBundle\Repository\PaymentRepository;
use App\Bundles\OrderBundle\Service\AbstractOrderService;
use App\Repository\AbstractOrderRepository;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;

class OrderPaymentFailedSubscriber implements EventSubscriberInterface
{
    public function __construct(
        private readonly PaymentRepository $paymentRepository,
        private readonly AbstractOrderRepository $orderRepository,
        private readonly AbstractOrderService $orderService
    ) {}

    public static function getSubscribedEvents(): array
    {
        return [
            PaymentFailedEvent::class => 'onPaymentFailed',
        ];
    }

    public function onPaymentFailed(PaymentFailedEvent $event): void
    {
        $payment = $this->paymentRepository->find($event->getPaymentId());

        if (!$payment || $payment->getContextType() !== PaymentContextType::ORDER) {
            return;
        }

        $order = $this->orderRepository->find($payment->getContextId());

        if ($order && !$order->getStatus()->isFinalized()) {
            // Chamamos a mesma lógica de gestão de falhas que o Expired usa
            $this->orderService->handlePaymentFailure(
                $order, 
                $payment->getId(), 
                $event->getErrorMessage() // Passamos o motivo real (ex: "Cartão sem saldo")
            );
        }
    }
}