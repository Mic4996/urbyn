<?php

namespace App\Bundles\PaymentBundle\Enum;

/**
 * Define o status de sincronização de uma entidade local com o Stripe.
 *
 * Esse enum é utilizado por entidades que implementam a interface StripeSyncableInterface.
 */
enum SyncStatus: string
{
    /**
     * Entidade está totalmente sincronizada com o Stripe.
     */
    case SYNCED = 'synced';

    /**
     * Entidade existe apenas localmente (ainda não enviada ao Stripe).
     */
    case LOCAL_ONLY = 'local_only';

    /**
     * Entidade existe apenas no Stripe e ainda não foi persistida localmente.
     */
    case REMOTE_ONLY = 'remote_only';

    /**
     * Dados locais e remotos divergem (possível conflito).
     */
    case CONFLICT = 'conflict';

    /**
     * Sincronização anterior falhou (erro de comunicação, validação, etc.).
     */
    case FAILED = 'failed';

    /**
     * Helper para exibir uma descrição legível.
     */
    public function label(): string
    {
        return match ($this) {
            self::SYNCED => 'Sincronizado',
            self::LOCAL_ONLY => 'Apenas local',
            self::REMOTE_ONLY => 'Apenas remoto',
            self::CONFLICT => 'Conflito detectado',
            self::FAILED => 'Falha na sincronização',
        };
    }

    /**
     * Helper para determinar se está em estado sincronizado.
     */
    public function isSynced(): bool
    {
        return $this === self::SYNCED;
    }

    /**
     * Helper para determinar se o item precisa de sincronização.
     */
    public function needsSync(): bool
    {
        return in_array($this, [
            self::LOCAL_ONLY,
            self::REMOTE_ONLY,
            self::CONFLICT,
            self::FAILED,
        ], true);
    }
}
