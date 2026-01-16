<?php

namespace App\Enum;

use Stripe\Climate\Order;

enum OrderStatus: string
{
    // Fluxo inicial do cliente
    case DRAFT = 'draft';                        // Pedido ainda sendo montado pelo cliente
    case AWAITING_CONFIRMATION = 'awaiting_confirmation'; // Aguardando aceitação do estabelecimento
    case CONFIRMED = 'confirmed'; // Pedido confirmado pelo estabelecimento
    
    // Pagamento
    case AWAITING_PAYMENT = 'awaiting_payment';  // Aguardando pagamento do cliente
    case PAID = 'paid';                          // Pedido pago pelo cliente

    // Execução do pedido
    case PROCESSING = 'processing';              // Pedido em preparo, produção ou envio
    case READY = 'ready';                        // Pedido pronto para retirada ou envio
    case DELIVERING = 'delivering';              // Em transporte / em rota
    case COMPLETED = 'completed';                // Concluído / entregue

    // Cancelamentos
    case REJECTED_NO_STOCK = 'rejected_no_stock'; // Recusado por falta de estoque
    case REJECTED_END_ESPEDIENT = 'rejected_end_espedient'; // Recusado por fim do expediente
    case CANCELED = 'canceled';                  // Cancelado após aceitação

    // Métodos auxiliares
    public function label(): string
    {
        return match ($this) {
            self::DRAFT => 'Rascunho',
            self::AWAITING_CONFIRMATION => 'Aguardando confirmação',
            self::CONFIRMED => 'Pedido confirmado',
            self::AWAITING_PAYMENT => 'Aguardando pagamento',
            self::PAID => 'Pago',
            self::PROCESSING => 'Em processamento',
            self::READY => 'Pronto para retirada',
            self::DELIVERING => 'Em entrega',
            self::COMPLETED => 'Concluído',
            self::CANCELED => 'Cancelado',
            self::REJECTED_NO_STOCK => 'Recusado (sem estoque)',
            self::REJECTED_END_ESPEDIENT => 'Recusado (fim do expediente)',
        };
    }

    /**
     * Label alternativo para visão do gestor (dashboard/admin).
     */
    public function managerLabel(): string
    {
        return match ($this) {
            self::DRAFT => 'Rascunho',
            self::AWAITING_CONFIRMATION => 'Confirmar pedido',
            self::CONFIRMED => 'Confirmar pedido',
            self::AWAITING_PAYMENT => 'Solicitar pagamento',
            self::PAID => 'Pago',
            self::PROCESSING => 'Iniciar processamento',
            self::READY => 'Marcar como pronto para retirada',
            self::DELIVERING => 'Em rota de entrega',
            self::COMPLETED => 'Concluir pedido',
            self::REJECTED_NO_STOCK => 'Recusar (sem estoque)',
            self::REJECTED_END_ESPEDIENT => 'Recusar (fim do expediente)',
            self::CANCELED => 'Cancelar pedido',
        };
    }

    public function colorClass(): string
    {
        return match ($this) {
            self::DRAFT => 'text-gray-500',
            self::AWAITING_CONFIRMATION => 'text-yellow-500',
            self::CONFIRMED => 'text-green-500',
            self::AWAITING_PAYMENT => 'text-blue-500',
            self::PAID => 'text-green-500',
            self::PROCESSING, self::READY, self::DELIVERING => 'text-indigo-500',
            self::COMPLETED => 'text-green-600',
            self::REJECTED_NO_STOCK, self::REJECTED_END_ESPEDIENT, self::CANCELED => 'text-red-600',
        };
    }

    public function badgeClass(): string
    {
        return match ($this) {
            self::DRAFT => 'bg-gray-100 text-gray-800',
            self::AWAITING_CONFIRMATION => 'bg-yellow-100 text-yellow-800',
            self::CONFIRMED => 'bg-green-100 text-green-800',
            self::AWAITING_PAYMENT => 'bg-blue-100 text-blue-800',
            self::PAID => 'bg-green-100 text-green-800',
            self::PROCESSING, self::READY, self::DELIVERING => 'bg-indigo-100 text-indigo-800',
            self::COMPLETED => 'bg-green-100 text-green-800',
            self::REJECTED_NO_STOCK, self::REJECTED_END_ESPEDIENT, self::CANCELED => 'bg-red-100 text-red-800',
        };
    }

    public function isDraft(): bool
    {
        return $this === self::DRAFT;
    }
    
    public function isFinalized(): bool
    {
        return match ($this) {
            self::COMPLETED,
            self::CANCELED,
            self::REJECTED_NO_STOCK,
            self::REJECTED_END_ESPEDIENT => true,
            default => false,
        };
    }

    public function isActive(): bool
    {
        return match ($this) {
            self::AWAITING_CONFIRMATION,
            self::AWAITING_PAYMENT,
            self::PAID,
            self::CONFIRMED,
            self::PROCESSING,
            self::READY,
            self::DELIVERING => true,
            default => false,
        };
    }

    public function isAwaitingPayment(): bool
    {
        return $this === self::AWAITING_PAYMENT;
    }

    public static function forManager(): array
    {
        return [
            self::AWAITING_CONFIRMATION,
            self::CONFIRMED,
            self::AWAITING_PAYMENT,
            self::PAID,
            self::PROCESSING,
            self::READY,
            self::DELIVERING,
            self::COMPLETED,
            self::CANCELED,
            self::REJECTED_NO_STOCK,
            self::REJECTED_END_ESPEDIENT,
        ];
    }

    public function isPaid(): bool
    {
        return $this === self::PAID;
    }

    public function isCanceled(): bool
    {
        return $this === self::CANCELED;
    }

    public function isRejected(): bool 
    {
        return $this === self::REJECTED_NO_STOCK || $this === self::REJECTED_END_ESPEDIENT;
    }

    public function isRejectedNoStock(): bool
    {
        return $this === self::REJECTED_NO_STOCK;
    }

    public function isRejectedEndEspedient(): bool
    {
        return $this === self::REJECTED_END_ESPEDIENT;
    }

    /**
     * Retorna opções formatadas para o FormType (label => value),
     * filtrando o status atual e garantindo uma ordem lógica.
     */
    public static function optionsForForm(?self $current = null, bool $forManager = false): array
    {
        $options = [];
        foreach (self::forManager() as $status) {
            if ($current && $current === $status) {
                continue;
            }

            $label = $forManager ? $status->managerLabel() : $status->label();
            $options[$label] = $status;
        }

        return $options;
    }

    public static function cancelableStatuses(OrderActionSource $source): array
    {
        return match ($source) {
            OrderActionSource::CUSTOMER => [
                self::AWAITING_CONFIRMATION,
                self::AWAITING_PAYMENT,
                self::CONFIRMED,
                self::PAID,
            ],
            OrderActionSource::SELLER => [
                self::DRAFT,
                self::AWAITING_CONFIRMATION,
                self::AWAITING_PAYMENT,
                self::CONFIRMED,
                self::PAID,
            ],
            OrderActionSource::PAYMENT_GATEWAY => [
                self::AWAITING_PAYMENT,
                self::PAID,
            ],
            default => [],
        };
    }

    public static function isCancelable(OrderActionSource $source, self $status): bool
    {
        return in_array($status, self::cancelableStatuses($source), true);
    }
    
}
