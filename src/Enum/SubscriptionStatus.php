<?php

namespace App\Enum;

enum SubscriptionStatus: string
{

    /**
     * Status da assinatura não definido.
     * - Se o cliente não possui uma assinatura.
     * - Este status e do sistema e não do Stripe.
     * - O Stripe não possui um status equivalente.
     */
    case NONE = 'none';

    /**
     * A assinatura falhou no pagamento inicial e aguarda tentativa.
     */
    case INCOMPLETE = 'incomplete';

    /**
     * O pagamento inicial falhou e expirou após 23 horas.
     */
    case INCOMPLETE_EXPIRED = 'incomplete_expired';

    /**
     * Status da assinatura em teste.
     * - Se o cliente estiver em um período de teste gratuito.
     */
    case TRIALING = 'trialing';

    /**
     * Status da assinatura ativa.
     * - Se o cliente estiver em um plano ativo.
     */
    case ACTIVE = 'active';

    /**
     * Status da assinatura vencida.
     * - Se o cliente não pagou a fatura e a assinatura está vencida.
     */
    case PAST_DUE = 'past_due';

    /**
     * Status da assinatura cancelada.
     * - Se o cliente cancelar a assinatura.
     */
    case CANCELED = 'canceled';

    /**
     * Status de pagamento não realizado.
     * - Se todas as tentativas para um pagamento falharem.
     * - Se uma fatura estiver vencida até 30 dias. 
     */
    case UNPAID = 'unpaid';

    /**
     * Status da assinatura pausada.
     */
    case PAUSED = 'paused';

    /**
     * Cria uma instância de SubscriptionStatus a partir do status do Stripe.
     *
     * @param string $status O status da assinatura no Stripe.
     * @return SubscriptionStatus|null A instância correspondente ou null se o status não for reconhecido.
     */
    public static function fromStripeStatus(string $status): ?self
    {
        return match ($status) {
            'incomplete' => self::INCOMPLETE,
            'incomplete_expired' => self::INCOMPLETE_EXPIRED,
            'trialing' => self::TRIALING,
            'active' => self::ACTIVE,
            'past_due' => self::PAST_DUE,
            'canceled' => self::CANCELED,
            'unpaid' => self::UNPAID,
            'paused' => self::PAUSED,
            default => null,
        };
    }

    public function isFailed(): bool
    {
        return \in_array($this, [self::INCOMPLETE_EXPIRED, self::UNPAID], true);
    }

    /**
     * Verifica se o status é considerado terminal.
     *
     * @return bool Verdadeiro se o status for terminal, falso caso contrário.
     */
    public function isTerminal(): bool
    {
        return in_array($this, [self::INCOMPLETE_EXPIRED, self::CANCELED, self::UNPAID], true);
    }

    public function isActive(): bool
    {
        return $this === self::ACTIVE || $this === self::TRIALING;
    }

    public function isCanceled(): bool
    {
        return $this === self::CANCELED;
    }

    public function isIncomplete(): bool
    {
        return $this === self::INCOMPLETE || $this === self::INCOMPLETE_EXPIRED;
    }

    public function isPastDue(): bool
    {
        return $this === self::PAST_DUE;
    }

    public function isUnpaid(): bool
    {
        return $this === self::UNPAID;
    }

    public function isPaused(): bool
    {
        return $this === self::PAUSED;
    }

    public function isTrial(): bool
    {
        return $this === self::TRIALING;
    }

    public function getLabel(): string
    {
        return match ($this) {
            self::INCOMPLETE => 'Incompleto',
            self::INCOMPLETE_EXPIRED => 'Incompleto Expirado',
            self::TRIALING => 'Em Período de Teste',
            self::ACTIVE => 'Ativo',
            self::PAST_DUE => 'Atrasado',
            self::CANCELED => 'Cancelado',
            self::UNPAID => 'Não Pago',
            self::PAUSED => 'Pausado',
        };
    }
}
