<?php

namespace App\Bundles\PaymentBundle\Enum;

enum PaymentStatus: string
{
    // Status iniciais e de processamento
    case CREATED = 'created';            // Criado localmente, ainda sem sessão de pagamento
    case PENDING = 'pending';            // Sessão iniciada, aguardando pagamento
    case PROCESSING = 'processing';      // Pagamento em processamento (ex: boleto, pix)
    case REQUIRES_ACTION = 'requires_action'; // Aguardando ação do usuário (3DS, autenticação)

    // Resultados finais
    case PAID = 'paid';
    case FAILED = 'failed';
    case EXPIRED = 'expired';
    case CANCELED = 'canceled';

    // ESTADOS DE ESTORNO
    case REFUND_PENDING = 'refund_pending';     // Estorno solicitado, aguardando conclusão (Retry)
    case REFUNDED = 'refunded';                // Estorno total confirmado pelo Gateway
    //case PARTIALLY_REFUNDED = 'partially_refunded'; // Estorno parcial confirmado

    // Pagamento sem cobrança (ex: trial, assinatura gratuita)
    case NO_PAYMENT_REQUIRED = 'no_payment_required';

    public function label(): string
    {
        return match ($this) {
            self::CREATED => 'Criado',
            self::PENDING => 'Aguardando Pagamento',
            self::PROCESSING => 'Em Processamento',
            self::REQUIRES_ACTION => 'Aguardando Autenticação',
            self::PAID => 'Pago',
            self::FAILED => 'Falhou',
            self::EXPIRED => 'Expirado',
            self::CANCELED => 'Cancelado',
            self::REFUND_PENDING => 'Estorno Pendente',
            self::REFUNDED => 'Reembolsado',
            //self::PARTIALLY_REFUNDED => 'Reembolsado Parcial',
            self::NO_PAYMENT_REQUIRED => 'Sem Cobrança',
            default => $this->value
        };
    }

    public function colorClass(): string
    {
        return match ($this) {
            self::CREATED => 'text-gray-500 dark:text-gray-400',
            self::PENDING, self::REQUIRES_ACTION => 'text-yellow-600 dark:text-yellow-400',
            self::PROCESSING => 'text-blue-600 dark:text-blue-400',
            self::PAID => 'text-green-600 dark:text-green-400',
            self::FAILED => 'text-red-600 dark:text-red-400',
            self::EXPIRED => 'text-gray-500 dark:text-gray-400',
            self::CANCELED => 'text-gray-500 dark:text-gray-400',
            self::NO_PAYMENT_REQUIRED => 'text-emerald-600 dark:text-emerald-400',
            self::REFUND_PENDING => 'text-amber-600 dark:text-amber-400',
            self::REFUNDED => 'text-indigo-600 dark:text-indigo-400',
            //self::PARTIALLY_REFUNDED => 'text-indigo-500',
            default => 'text-gray-500'
        };
    }

    public function badgeClass(): string
    {
        return match ($this) {
            self::CREATED => 'bg-gray-100 text-gray-800',
            self::PENDING, self::REQUIRES_ACTION => 'bg-yellow-100 text-yellow-800',
            self::PROCESSING => 'bg-blue-100 text-blue-800',
            self::PAID => 'bg-green-100 text-green-800',
            self::FAILED => 'bg-red-100 text-red-800',
            self::EXPIRED => 'bg-gray-100 text-gray-800',
            self::CANCELED => 'bg-gray-100 text-gray-800',
            self::NO_PAYMENT_REQUIRED => 'bg-emerald-100 text-emerald-800',
            self::REFUND_PENDING => 'bg-amber-100 text-amber-800',
            self::REFUNDED => 'bg-indigo-100 text-indigo-800',
            //self::PARTIALLY_REFUNDED => 'bg-indigo-50 text-indigo-700',
            default => 'bg-gray-100 text-gray-800'
        };
    }

    public function isFinal(): bool
    {
        return in_array($this, [
            self::PAID,
            self::FAILED,
            self::EXPIRED,
            self::CANCELED,
            self::REFUNDED,
            self::NO_PAYMENT_REQUIRED,
        ], true);
    }

    // is Paid
    public function isPaid(): bool
    {
        return $this === self::PAID;
    }

    // Failed
    public function isFailed(): bool
    {
        return $this === self::FAILED;
    }

    // Expired
    public function isExpired(): bool
    {
        return $this === self::EXPIRED;
    }

    // Canceled
    public function isCanceled(): bool
    {
        return $this === self::CANCELED;
    }

    // Refunded
    public function isRefunded(): bool
    {
        return $this === self::REFUNDED;
    }

    // Refund Pending
    public function isRefundPending(): bool
    {
        return $this === self::REFUND_PENDING;
    }
    
}
