<?php

namespace App\EventListener;

use App\Bundles\PaymentBundle\Enum\PaymentContextType;
use App\Bundles\PaymentBundle\Enum\PaymentStatus;
use App\Bundles\PaymentBundle\Event\PaymentStatusChangedEvent;
use App\Bundles\PaymentBundle\Repository\PaymentRepository;
use App\Service\AbstractOrderService;
use Psr\Log\LoggerInterface;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;

class OrderPaymentStatusListener
{
    public function __construct(
        private PaymentRepository $paymentRepository,
        private AbstractOrderService $orderService,
        private LoggerInterface $logger
        )
    {}

    #[AsEventListener(event: PaymentStatusChangedEvent::class)]
    public function __invoke(PaymentStatusChangedEvent $event): void
    {
        // Só trata eventos de pagamento de pedidos (Order)
        if ($event->contextType !== PaymentContextType::ORDER) {
            return;
        }

        // Loggar novo evento
        $this->logger->info('[OrderPaymentStatusHandler] PaymentStatusChangedEvent recebido', [
            'payment_id' => $event->paymentId,
            'previous_status' => $event->previousStatus,
            'new_status' => $event->newStatus
        ]);

        // Encontra o pagamento
        $payment = $this->paymentRepository->find($event->paymentId);
        if (!$payment) {
            $this->logger->warning('[OrderPaymentStatusHandler] Pagamento não encontrado.', [
                'payment_id' => $event->paymentId,
            ]);
            return;
        }

        $order = $this->orderService->getOrderByPayment($payment->getId());
        if (!$order) {
            $this->logger->warning('[OrderPaymentStatusHandler] Pedido não encontrado para o pagamento.', [
                'payment_id' => $event->paymentId,
            ]);
            return;
        }

        switch ($event->newStatus) {
            case PaymentStatus::PAID:
                $this->orderService->markAsPaid($order, $event->gatewayName);
                break;

            /* case PaymentStatus::FAILED:
            case PaymentStatus::CANCELED:
                $this->orderService->markAsPaymentFailed($order);
                break;

            case PaymentStatus::REFUNDED:
                $this->orderService->markAsRefunded($order);
                break; */
        }
    }
}
