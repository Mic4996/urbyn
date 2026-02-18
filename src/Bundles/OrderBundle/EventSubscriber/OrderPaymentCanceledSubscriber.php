<?php

namespace App\Bundles\OrderBundle\EventSubscriber;

use App\Bundles\PaymentBundle\Enum\PaymentContextType;
use App\Bundles\PaymentBundle\Repository\PaymentRepository;
use App\Bundles\OrderBundle\Service\AbstractOrderService;
use App\Bundles\PaymentBundle\Event\PaymentCanceledEvent;
use App\Repository\AbstractOrderRepository;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;

class OrderPaymentCanceledSubscriber implements EventSubscriberInterface
{
    public function __construct(
        private readonly PaymentRepository $paymentRepository,
        private readonly AbstractOrderRepository $orderRepository,
        private readonly AbstractOrderService $orderService
    ) {}

    public static function getSubscribedEvents(): array
    {
        return [
            PaymentCanceledEvent::class => 'onPaymentCanceled',
        ];
    }

    public function onPaymentCanceled(PaymentCanceledEvent $event): void
    {
        $payment = $this->paymentRepository->find($event->getPaymentId());

        if (!$payment || $payment->getContextType() !== PaymentContextType::ORDER) {
            return;
        }

        $order = $this->orderRepository->find($payment->getContextId());
        if ($order) {
            $this->orderService->handlePaymentFailure(
                $order, 
                $payment->getId()
            );
        }
    }
}