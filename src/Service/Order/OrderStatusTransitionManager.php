<?php

namespace App\Service\Order;

use App\Enum\OrderStatus;
use App\Entity\Abstracts\AbstractOrder;
use App\Entity\OrderChangeLog;
use Doctrine\ORM\EntityManagerInterface;
/* use App\Event\OrderStatusChangedEvent;
use App\Event\OrderCompletedEvent;
use App\Event\OrderCanceledEvent;
use App\Event\OrderRejectedEvent; */
use Symfony\Contracts\EventDispatcher\EventDispatcherInterface;

final class OrderStatusTransitionManager
{
    public function __construct(
        private readonly EventDispatcherInterface $dispatcher,
        private readonly EntityManagerInterface $em
    ) {}

    /**
     * Retorna os status permitidos para transição a partir de um status atual.
     */
    public function getAllowedTransitions(AbstractOrder $order, OrderStatus $current): array
    {
        return match ($current) {
            // ----------------------
            // FLUXO INICIAL
            // ----------------------
            OrderStatus::DRAFT => [
                OrderStatus::AWAITING_CONFIRMATION,
                OrderStatus::CANCELED,
            ],
            OrderStatus::AWAITING_CONFIRMATION => [
                    OrderStatus::CONFIRMED,
                    OrderStatus::REJECTED_NO_STOCK,
                    OrderStatus::REJECTED_END_ESPEDIENT,
                    OrderStatus::CANCELED,
            ],

            OrderStatus::CONFIRMED => (function() use ($order) {
                $transitions = [
                    OrderStatus::CANCELED,
                ];

                return array_merge(
                    match ($order->getPaymentMethod()?->isOnline() || $order->getPaymentMethod()?->isPixManual()) {
                        true => [OrderStatus::AWAITING_PAYMENT],
                        false => [OrderStatus::PROCESSING],
                    },
                    $transitions
                );
            })(),

            // ----------------------
            // PAGAMENTO
            // ----------------------
            OrderStatus::AWAITING_PAYMENT => (function() use ($order) {
                $transitions = [
                    OrderStatus::CANCELED,
                ];

                return array_merge(
                    match ($order->getPaymentMethod()?->isPixManual()) {
                        true => [OrderStatus::PAID],
                        false => []
                    },
                    $transitions
                );
            })(),

            // PAGO
            OrderStatus::PAID => [
                OrderStatus::PROCESSING,
                OrderStatus::CANCELED,
            ],

            // ----------------------
            // EXECUÇÃO
            // ----------------------
            OrderStatus::PROCESSING => (function() use ($order) {
                $transitions = [
                    OrderStatus::CANCELED,
                ];

                return array_merge(
                    match ($order->getDeliveryType()?->isPickup()) {
                        true => [OrderStatus::READY],
                        false => [OrderStatus::DELIVERING]
                    },
                    $transitions
                );
            })(),
            /*  [
                OrderStatus::READY,
                OrderStatus::CANCELED,
            ], */

            OrderStatus::READY => [
                OrderStatus::DELIVERING,
                OrderStatus::COMPLETED,
                OrderStatus::CANCELED,
            ],

            OrderStatus::DELIVERING => [
                OrderStatus::COMPLETED,
                OrderStatus::CANCELED,
            ],

            // ----------------------
            // FINAIS
            // ----------------------
            OrderStatus::COMPLETED,
            OrderStatus::REJECTED_NO_STOCK,
            OrderStatus::REJECTED_END_ESPEDIENT,
            OrderStatus::CANCELED => [
            ],

            default => [],
        };
    }

    /**
     * Verifica se a transição de um status atual para outro é válida.
     */
    public function canTransition(AbstractOrder $order, OrderStatus $from, OrderStatus $to): bool
    {
        return in_array($to, $this->getAllowedTransitions($order, $from), true);
    }

    /**
     * Tenta aplicar a transição e dispara eventos apropriados.
     */
    public function transition(
        AbstractOrder $order,
        OrderStatus $newStatus,
        ?string $changedBy = null,
        ?string $note = null
    ): bool {
        $oldStatus = $order->getStatus();

        if (!$this->canTransition($order, $oldStatus, $newStatus)) {
            return false;
        }

        // Atualiza o status do pedido
        $order->setStatus($newStatus);

        // Cria o registro de log da mudança de status
        $log = OrderChangeLog::forStatus(
            $order,
            $oldStatus,
            $newStatus,
            $changedBy,
            $note ?? sprintf('Status alterado de "%s" para "%s".', $oldStatus->label(), $newStatus->label())
        );

        $this->em->persist($log);

        /*
        // Eventos podem ser despachados aqui, se necessário:
        $this->dispatcher->dispatch(new OrderStatusChangedEvent($order, $oldStatus, $newStatus));

        match ($newStatus) {
            OrderStatus::COMPLETED => $this->dispatcher->dispatch(new OrderCompletedEvent($order)),
            OrderStatus::CANCELED => $this->dispatcher->dispatch(new OrderCanceledEvent($order)),
            OrderStatus::REJECTED_NO_STOCK,
            OrderStatus::REJECTED_END_ESPEDIENT => $this->dispatcher->dispatch(new OrderRejectedEvent($order, $newStatus)),
            default => null,
        };
        */

        return true;
    }


/*     public function transition(AbstractOrder $order, OrderStatus $newStatus, ?string $changedBy = null, ?string $note = null): bool
    {
         $oldStatus = $order->getStatus();

        if (!$this->canTransition($oldStatus, $newStatus)) {
            return false;
        }

        $order->setStatus($newStatus);

        // Cria histórico
        $history = new OrderStatusHistory($order, $newStatus, $changedBy, $note);
        $this->em->persist($history);
        $this->em->flush();

        // Evento genérico de mudança de status
        $this->dispatcher->dispatch(new OrderStatusChangedEvent($order, $oldStatus, $newStatus));

        // Eventos específicos por tipo de status
        match ($newStatus) {
            OrderStatus::COMPLETED => $this->dispatcher->dispatch(new OrderCompletedEvent($order)),
            OrderStatus::CANCELED => $this->dispatcher->dispatch(new OrderCanceledEvent($order)),
            OrderStatus::REJECTED_NO_STOCK,
            OrderStatus::REJECTED_END_ESPEDIENT => $this->dispatcher->dispatch(new OrderRejectedEvent($order, $newStatus)),
            default => null
        }; 

        return true;
    } */
}
