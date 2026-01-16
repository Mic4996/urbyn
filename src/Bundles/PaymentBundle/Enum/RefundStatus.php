<?php

namespace App\Bundles\PaymentBundle\Enum;

enum RefundStatus: string
{
    case PENDING = 'pending';                 // Criado, aguardando processamento
    case PROCESSING = 'processing';           // Enviado ao Gateway, aguardando resposta
    case COMPLETED = 'completed';             // Estorno confirmado com sucesso
    case RETRY_SCHEDULED = 'retry_scheduled'; // Falhou (ex: saldo insuficiente), agendado para nova tentativa
    case FAILED_CRITICAL = 'failed_critical'; // Falhou após todas as tentativas (requer intervenção humana)
    case CANCELED = 'canceled';               // Cancelado manualmente (raro)

    /**
     * Retorna a cor para o layout Tailwind do Urbyn (Uso com Indigo como primária).
     */
    public function getColor(): string
    {
        return match ($this) {
            self::PENDING => 'bg-slate-100 text-slate-700',
            self::PROCESSING => 'bg-indigo-100 text-indigo-700',
            self::COMPLETED => 'bg-emerald-100 text-emerald-700',
            self::RETRY_SCHEDULED => 'bg-amber-100 text-amber-700 border border-amber-200',
            self::FAILED_CRITICAL => 'bg-red-100 text-red-700 font-bold',
            self::CANCELED => 'bg-gray-200 text-gray-500',
        };
    }

    /**
     * Rótulo amigável para exibição nos cards.
     */
    public function getLabel(): string
    {
        return match ($this) {
            self::PENDING => 'Aguardando',
            self::PROCESSING => 'Processando',
            self::COMPLETED => 'Estornado com sucesso',
            self::RETRY_SCHEDULED => 'Reagendado (Saldo insuficiente)',
            self::FAILED_CRITICAL => 'Falha Crítica (Ação necessária)',
            self::CANCELED => 'Cancelado',
        };
    }

    /**
     * Verifica se o status permite uma nova tentativa.
     */
    public function canRetry(): bool
    {
        return in_array($this, [self::PENDING, self::RETRY_SCHEDULED], true);
    }
}