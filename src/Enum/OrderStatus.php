<?php

namespace App\Enum;

enum OrderStatus: string
{
    // Fluxo inicial do cliente
    case DRAFT = 'draft';                        // Pedido ainda sendo montado pelo cliente
    case AWAITING_CONFIRMATION = 'awaiting_confirmation'; // Aguardando aceitação do estabelecimento

    // Pagamento
    case AWAITING_PAYMENT = 'awaiting_payment';  // Aguardando pagamento do cliente
    case PAYMENT_PROCESSING = 'payment_processing'; // Pagamento em análise ou aguardando retorno do gateway
    case PAYMENT_FAILED = 'payment_failed';      // Falha no pagamento
    case PAYMENT_REFUNDED = 'payment_refunded';  // Pagamento reembolsado
    case PAID = 'paid';                          // Pagamento confirmado

    // Execução do pedido
    case PROCESSING = 'processing';              // Pedido em preparo, produção ou envio
    case READY = 'ready';                        // Pedido pronto para retirada ou envio
    case DELIVERING = 'delivering';              // Em transporte / em rota
    case COMPLETED = 'completed';                // Concluído / entregue

    // Cancelamentos
    case REJECTED = 'rejected';                  // Recusado antes do pagamento
    case CANCELED = 'canceled';                  // Cancelado após aceitação
    case EXPIRED = 'expired';                    // Pedido expirou (sem pagamento no prazo)

    // Métodos auxiliares
    public function label(): string
    {
        return match ($this) {
            self::DRAFT => 'Rascunho',
            self::AWAITING_CONFIRMATION => 'Aguardando confirmação',
            self::AWAITING_PAYMENT => 'Aguardando pagamento',
            self::PAYMENT_PROCESSING => 'Processando pagamento',
            self::PAYMENT_FAILED => 'Falha no pagamento',
            self::PAYMENT_REFUNDED => 'Reembolsado',
            self::PAID => 'Pago',
            self::PROCESSING => 'Em processamento',
            self::READY => 'Pronto para retirada/envio',
            self::DELIVERING => 'Em entrega',
            self::COMPLETED => 'Concluído',
            self::REJECTED => 'Recusado',
            self::CANCELED => 'Cancelado',
            self::EXPIRED => 'Expirado',
        };
    }

    public function colorClass(): string
    {
        return match ($this) {
            self::DRAFT => 'text-gray-500',
            self::AWAITING_CONFIRMATION => 'text-yellow-500',
            self::AWAITING_PAYMENT => 'text-blue-500',
            self::PAYMENT_PROCESSING => 'text-blue-400',
            self::PAID => 'text-green-500',
            self::PROCESSING, self::READY, self::DELIVERING => 'text-indigo-500',
            self::COMPLETED => 'text-green-600',
            self::PAYMENT_FAILED, self::PAYMENT_REFUNDED, self::REJECTED, self::CANCELED, self::EXPIRED => 'text-red-600',
        };
    }

    public function badgeClass(): string
    {
        return match ($this) {
            self::DRAFT => 'bg-gray-100 text-gray-800',
            self::AWAITING_CONFIRMATION => 'bg-yellow-100 text-yellow-800',
            self::AWAITING_PAYMENT => 'bg-blue-100 text-blue-800',
            self::PAYMENT_PROCESSING => 'bg-blue-100 text-blue-800',
            self::PAID => 'bg-green-100 text-green-800',
            self::PROCESSING, self::READY, self::DELIVERING => 'bg-indigo-100 text-indigo-800',
            self::COMPLETED => 'bg-green-100 text-green-800',
            self::PAYMENT_FAILED, self::PAYMENT_REFUNDED, self::REJECTED, self::CANCELED, self::EXPIRED => 'bg-red-100 text-red-800',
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
            self::REJECTED,
            self::PAYMENT_REFUNDED,
            self::EXPIRED => true,
            default => false,
        };
    }

    public function isActive(): bool
    {
        return match ($this) {
            self::AWAITING_CONFIRMATION,
            self::AWAITING_PAYMENT,
            self::PAYMENT_PROCESSING,
            self::PAID,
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
/*     public function isAwaitingConfirmation(): bool
    {
        return $this === self::AWAITING_CONFIRMATION;
    }
    public function isProcessing(): bool
    {
        return $this === self::PAYMENT_PROCESSING;
    }
    public function isPaid(): bool
    {
        return $this === self::PAID;
    }
    public function isPaymentFailed(): bool
    {
        return $this === self::PAYMENT_FAILED;
    }
    public function isPaymentRefunded(): bool
    {
        return $this === self::PAYMENT_REFUNDED;
    } */
}
