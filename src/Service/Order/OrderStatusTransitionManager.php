<?php

namespace App\Service\Order;

use App\Enum\OrderStatus;
use App\Entity\Abstracts\AbstractOrder;
use App\Enum\OrderActionSource;
use App\Event\Order\OrderStatusChangedEvent;
use Stripe\Climate\Order;
use Symfony\Contracts\EventDispatcher\EventDispatcherInterface;

final class OrderStatusTransitionManager
{
    public function __construct(
        private readonly EventDispatcherInterface $eventDispatcher,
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
                //OrderStatus::CANCELED,
            ],
            OrderStatus::AWAITING_CONFIRMATION => [
                    OrderStatus::CONFIRMED,
                    OrderStatus::REJECTED_NO_STOCK,
                    OrderStatus::REJECTED_END_ESPEDIENT,
                    //OrderStatus::CANCELED,
            ],

            OrderStatus::CONFIRMED => (function() use ($order) {
                $transitions = [
                    //OrderStatus::CANCELED,
                ];

                return array_merge(
                    match ($order->getPaymentFlow()?->isOnline()) {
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
                    //OrderStatus::CANCELED,
                ];

                return array_merge(
                    match ($order->getPaymentFlow()?->isOnline()) {
                        true => [OrderStatus::PAID],
                        false => []
                    },
                    $transitions
                );
            })(),

            // PAGO
            OrderStatus::PAID => [
                OrderStatus::PROCESSING,
                //OrderStatus::CANCELED,
            ],

            // ----------------------
            // EXECUÇÃO
            // ----------------------
            OrderStatus::PROCESSING => (function() use ($order) {
                $transitions = [
                    //OrderStatus::CANCELED,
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
                //OrderStatus::DELIVERING,
                OrderStatus::COMPLETED,
                //OrderStatus::CANCELED,
            ],

            OrderStatus::DELIVERING => [
                OrderStatus::COMPLETED,
                //OrderStatus::CANCELED,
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
    public function canTransition(AbstractOrder $order, OrderStatus $from, OrderStatus $to, OrderActionSource $source): bool
    {
        if ($from === $to) {
            return false;
        }
        
        if ($to === OrderStatus::CANCELED) {
            return OrderStatus::isCancelable($source, $from);
        }

        // Para outras transições, mantemos a lógica de permissões padrão
        return in_array($to, $this->getAllowedTransitions($order, $from), true);
    }

    /**
     * Tenta aplicar a transição e dispara eventos apropriados.
     */
    public function transition(
        AbstractOrder $order,
        OrderStatus $newStatus,
        OrderActionSource $source,
        ?string $note = null
    ): bool {
        $oldStatus = $order->getStatus();

        if (!$this->canTransition($order, $oldStatus, $newStatus, $source)) {
            return false;
        }

        // Atualiza o status do pedido na entidade
        $order->setStatus($newStatus);

        /**
         * ATALHO: Casos em que o OrderStatusChangedEvent é ignorado:
         * 1. Saída de DRAFT: Já tratado pelo OrderCreatedEvent.
         * 2. Ida para CANCELED: Já tratado pelo OrderCanceledEvent.
         */
        if ($oldStatus === OrderStatus::DRAFT || $newStatus === OrderStatus::CANCELED) {
            // Não registra log para Draft -> Outro status e qualquer transição para Cancelado
            return true;
        }

        // Isso permite que o sistema reaja (Estorno, Estoque, etc) de forma desacoplada
        $this->eventDispatcher->dispatch(
            new OrderStatusChangedEvent(
                $order, 
                $oldStatus, 
                $newStatus,
                $source,
                $note
            ),
            OrderStatusChangedEvent::NAME
        );

        return true;
    }
}
