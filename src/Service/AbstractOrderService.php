<?php

namespace App\Service;

use App\Entity\Abstracts\AbstractOrder;
use App\Enum\OrderStatus;
use App\Repository\AbstractOrderRepository;
use Psr\Log\LoggerInterface;

class AbstractOrderService
{
    public function __construct(
        private readonly AbstractOrderRepository $orderRepository,
        private readonly LoggerInterface $logger
    ) {}

    /**
     * Obtém o pedido associado a um pagamento específico.
     */
    public function getOrderByPayment(int $paymentId): ?AbstractOrder
    {
        return $this->orderRepository->findOneBy(['payment' => $paymentId]);
    }

    /**
     * Atualiza o status da ordem e notifica mudanças.
     */
    public function updateStatus(AbstractOrder $order, OrderStatus $newStatus, bool $dispatchEvent = true): void
    {
        $previousStatus = $order->getStatus();

        // Ignora se não houve mudança real
        if ($previousStatus === $newStatus) {
            return;
        }

        // Atualiza o status
        $order->setStatus($newStatus);
        $this->orderRepository->save($order, true);

        // Log estruturado
        $this->logger->info('[AbstractOrderService] Status da ordem atualizado', [
            'order_id' => $order->getId(),
            'previous' => $previousStatus->value ?? null,
            'new' => $newStatus->value,
        ]);

        // Despacha evento se habilitado
        if ($dispatchEvent) {
           /*  $this->dispatcher->dispatchAsync(
                new OrderStatusChangedEvent(
                    orderId: $order->getId(),
                    previousStatus: $previousStatus,
                    newStatus: $newStatus
                )
            ); */
        }
    }

    /**
     * Atalho para marcar como pago.
     */
    public function markAsPaid(AbstractOrder $order): void
    {
        $this->updateStatus($order, OrderStatus::PAID);
    }

    /**
     * Atalho para marcar como falha de pagamento.
     */
    public function markAsPaymentFailed(AbstractOrder $order): void
    {
        $this->updateStatus($order, OrderStatus::PAYMENT_FAILED);
    }

    /**
     * Atalho para marcar como reembolsado.
     */
    public function markAsRefunded(AbstractOrder $order): void
    {
        $this->updateStatus($order, OrderStatus::PAYMENT_REFUNDED);
    }
}
