<?php

namespace App\Bundles\OrderBundle\EventSubscriber;

use App\Bundles\OrderBundle\Service\AbstractOrderService;
use App\Bundles\PaymentBundle\Enum\PaymentContextType;
use App\Bundles\PaymentBundle\Event\PaymentExpiredEvent;
use App\Bundles\PaymentBundle\Repository\PaymentRepository;
use App\Entity\Abstracts\AbstractOrder;
use App\Repository\AbstractOrderRepository;
use Psr\Log\LoggerInterface;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;

class OrderPaymentExpiredSubscriber implements EventSubscriberInterface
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
            PaymentExpiredEvent::class => 'onPaymentExpired',
        ];
    }

    public function onPaymentExpired(PaymentExpiredEvent $event): void
    {
        if (!$event->getPaymentId()) {
            $this->logger->warning('[OrderPaymentExpiredSubscriber] Evento sem ID de pagamento.');
            return;
        }

        $payment = $this->paymentRepository->find($event->getPaymentId());
        if (!$payment) {
            $this->logger->warning('[OrderPaymentExpiredSubscriber] Pagamento não encontrado.', [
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

        // Só atualizamos se o pedido existir e não estiver finalizado
        if ($order && !$order->getStatus()->isFinalized()) {
            $this->orderService->handlePaymentFailure($order, $payment->getId());
        }
    }
}