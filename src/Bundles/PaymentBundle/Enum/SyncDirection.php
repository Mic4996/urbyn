<?php

namespace App\Bundles\PaymentBundle\Enum;

/**
 * Define a direção da sincronização com o Stripe.
 * 
 * - PUSH: Dados locais foram enviados para o Stripe.
 * - PULL: Dados foram importados do Stripe para o sistema local.
 * - BOTH: Sincronização bidirecional (ex: comparação e merge).
 */
enum SyncDirection: string
{
    case PUSH = 'push';
    case PULL = 'pull';
    case BOTH = 'both';

    /**
     * Retorna um rótulo legível para UI ou logs.
     */
    public function label(): string
    {
        return match ($this) {
            self::PUSH => '⬆️ Envio (Push)',
            self::PULL => '⬇️ Importação (Pull)',
            self::BOTH => '🔄 Bidirecional',
        };
    }

    /**
     * Verifica se a direção envolve envio (Push).
     */
    public function isPush(): bool
    {
        return in_array($this, [self::PUSH, self::BOTH], true);
    }

    /**
     * Verifica se a direção envolve importação (Pull).
     */
    public function isPull(): bool
    {
        return in_array($this, [self::PULL, self::BOTH], true);
    }
}
