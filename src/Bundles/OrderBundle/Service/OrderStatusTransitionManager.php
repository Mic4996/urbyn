<?php

namespace App\Bundles\OrderBundle\Service;

use App\Enum\OrderStatus;
use App\Entity\Abstracts\AbstractOrder;
use App\Enum\ActionSource;
use App\Event\Order\OrderStatusChangedEvent;
use Symfony\Contracts\EventDispatcher\EventDispatcherInterface;

final class OrderStatusTransitionManager
{
    public function __construct(
        private readonly EventDispatcherInterface $eventDispatcher,
    ) {}

    /**
     * Retorna os status permitidos para transição a partir de um status atual.
     * retornamos o próximo passo e opções de cancelamento.
     */
    public function getAllowedTransitions(AbstractOrder $order, OrderStatus $current, ActionSource $source): array
    {
        return match ($current) {
            OrderStatus::DRAFT => [OrderStatus::AWAITING_CONFIRMATION],

            // O GESTOR só vê isso. Ao clicar, o sistema processará o CONFIRMED.
            OrderStatus::AWAITING_CONFIRMATION => [
                OrderStatus::CONFIRMED,
                OrderStatus::CANCELED,
            ],

            // O CONFIRMED é um "túnel". Ele redireciona para o próximo status real.
            OrderStatus::CONFIRMED => (function() use ($order, $source) {
                // Somente o Vendedor ou o próprio Sistema podem confirmar um pedido.
                // O Cliente NUNCA confirma o próprio pedido após enviado.
                if ($source === ActionSource::CUSTOMER) {
                    return []; 
                }

                return $order->getPaymentFlow()?->isOnline()
                    ? [OrderStatus::AWAITING_PAYMENT]
                    : [OrderStatus::PROCESSING];
            })(),

            // Status automáticos (Gateway ou Sistema)
            OrderStatus::AWAITING_PAYMENT => match ($source) {
                ActionSource::SYSTEM, ActionSource::PAYMENT_GATEWAY => [OrderStatus::PAID, OrderStatus::CANCELED],
                ActionSource::SELLER => [OrderStatus::CANCELED], // Gestor não "paga" o pedido
                default => [],
            },
            
            OrderStatus::PAID => [OrderStatus::PROCESSING, OrderStatus::CANCELED],

            // EXECUÇÃO MANUAL (O gestor volta a interagir aqui)
            OrderStatus::PROCESSING => (function() use ($order) {
                $next = $order->getDeliveryType()?->isPickup() 
                    ? OrderStatus::READY 
                    : OrderStatus::DELIVERING;

                return [$next, OrderStatus::CANCELED];
            })(),

            OrderStatus::READY => [OrderStatus::COMPLETED, OrderStatus::CANCELED],
            OrderStatus::DELIVERING => [OrderStatus::COMPLETED, OrderStatus::CANCELED],

            default => [],
        };
    }


/*     public function getAllowedTransitions(AbstractOrder $order, OrderStatus $current): array
    {
        return match ($current) {
            // ----------------------
            // FLUXO INICIAL
            // ----------------------
            OrderStatus::DRAFT => [
                OrderStatus::AWAITING_CONFIRMATION,
            ],

            OrderStatus::AWAITING_CONFIRMATION => [
                OrderStatus::CONFIRMED,
                OrderStatus::CANCELED,
            ],

            OrderStatus::CONFIRMED => (function() use ($order) {
                $next = match ($order->getPaymentFlow()?->isOnline()) {
                    true => OrderStatus::AWAITING_PAYMENT,
                    false => OrderStatus::PROCESSING,
                };

                return [$next, OrderStatus::CANCELED];
            })(),

            OrderStatus::AWAITING_PAYMENT  => (function() use ($order) {
                $next = match ($order->getPaymentFlow()?->isOnline()) {
                    true => OrderStatus::PAID,
                    false => OrderStatus::PROCESSING,
                };

                return [$next, OrderStatus::CANCELED];
            })(),

            OrderStatus::PAID => [
                OrderStatus::PROCESSING,
                OrderStatus::CANCELED,
            ],

            // ----------------------
            // EXECUÇÃO
            // ----------------------
            OrderStatus::PROCESSING => (function() use ($order) {
                $next = $order->getDeliveryType()?->isPickup() 
                    ? OrderStatus::READY 
                    : OrderStatus::DELIVERING;

                return [$next, OrderStatus::CANCELED];
            })(),

            OrderStatus::READY => [
                OrderStatus::COMPLETED,
                OrderStatus::CANCELED,
            ],

            OrderStatus::DELIVERING => [
                OrderStatus::COMPLETED,
                OrderStatus::CANCELED,
            ],

            // Status finais não permitem transição
            default => [],
        };
    } */

    /**
     * Verifica se a transição de um status atual para outro é válida.
     * 
     * @param AbstractOrder $order
     * @param OrderStatus $from status anterior
     * @param OrderStatus $to novo status para o pedido
     * @param ActionSource $source quem executou a ação
     * @return bool
     */
    public function canTransition(AbstractOrder $order, OrderStatus $from, OrderStatus $to, ActionSource $source): bool
    {
        if ($from === $to) {
            return false;
        }
        
        if ($to === OrderStatus::CANCELED) {
            return in_array($from, $to->canBeCanceledBy($source), true);
        }

        // Para outras transições, mantemos a lógica de permissões padrão
        return in_array($to, $this->getAllowedTransitions($order, $from, $source), true);
    }

/*     public function transition(
        AbstractOrder $order,
        OrderStatus $newStatus,
        ActionSource $source,
        ?string $note = null
    ): bool {
        $oldStatus = $order->getStatus();

        if (!$this->canTransition($order, $oldStatus, $newStatus, $source)) {
            return false;
        }

        // Atualiza o status do pedido na entidade
        $order->setStatus($newStatus);

        
        // ATALHO: Casos em que o OrderStatusChangedEvent é ignorado:
         // 1. Saída de DRAFT: Já tratado pelo OrderCreatedEvent.
         // 2. Ida para CANCELED: Já tratado pelo OrderCanceledEvent.
       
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
    } */

    public function transition(
        AbstractOrder $order,
        OrderStatus $newStatus,
        ActionSource $source,
        ?string $note = null
    ): bool {
        $oldStatus = $order->getStatus();

        if (!$this->canTransition($order, $oldStatus, $newStatus, $source)) {
            return false;
        }

        $order->setStatus($newStatus);

        // DISPARE O EVENTO (Aqui os Subscribers enviarão WhatsApp, gerarão links, etc.)
        if ($oldStatus !== OrderStatus::DRAFT && $newStatus !== OrderStatus::CANCELED) {
            $this->eventDispatcher->dispatch(
                new OrderStatusChangedEvent($order, $oldStatus, $newStatus, $source, $note),
                OrderStatusChangedEvent::NAME
            );
        }

        // --- LÓGICA DE AUTO-FORWARD (O "Escorregador") ---

        // Túnel de Confirmação (CONFIRMED -> AWAITING_PAYMENT ou PROCESSING)
        if ($newStatus === OrderStatus::CONFIRMED) {
            $nextPossible = $this->getAllowedTransitions($order, OrderStatus::CONFIRMED, $source);
            if (!empty($nextPossible)) {
                $this->transition($order, $nextPossible[0], ActionSource::SYSTEM, 'Automação de fluxo pós-confirmação.');
            }
        }

        // Túnel de Pagamento (PAID -> PROCESSING)
        // Assim que o pagamento é confirmado, o pedido entra em preparo automaticamente.
        if ($newStatus === OrderStatus::PAID) {
            $nextPossible = $this->getAllowedTransitions($order, OrderStatus::PAID, $source);
            if (!empty($nextPossible)) {
                // O sistema assume o comando para colocar o pedido em produção
                $this->transition($order, $nextPossible[0], ActionSource::SYSTEM, 'Automação: Pagamento identificado, movido para produção.');
            }
        }

        return true;
    }
}
