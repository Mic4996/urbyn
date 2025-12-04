<?php

namespace App\Bundles\PaymentBundle\Contract;

use App\Bundles\PaymentBundle\Enum\SyncStatus;
use App\Bundles\PaymentBundle\Enum\SyncDirection;

/**
 * Interface base para entidades que mantêm sincronização com o Stripe.
 *
 * Implementações comuns:
 * - Product
 * - Price
 * - Entitlement
 * - ProductFeature
 *
 * Cada entidade deve possuir um identificador Stripe (ex: prod_xxx, price_xxx),
 * e campos de controle de sincronização (syncedAt, syncStatus, lastSyncDirection, lastSyncHash).
 */
interface StripeSyncableInterface
{
    /** ID do recurso no Stripe (ex: prod_xxx, price_xxx) */
    public function getStripeId(): ?string;

    /** Define (ou limpa) o ID do recurso no Stripe */
    public function setStripeId(?string $stripeId): self;

    /** Data/hora da última sincronização bem-sucedida */
    public function getSyncedAt(): ?\DateTimeImmutable;

    /** Marca como sincronizado agora (atualiza status e syncedAt) */
    public function markSynced(): self;

    /** Marca como não sincronizado (local only / reset de syncedAt) */
    public function markUnsynced(): self;

    /** Indica se precisa sincronizar com o Stripe (status != SYNCED) */
    public function needsSync(): bool;

    /** Retorna o status de sincronização atual */
    public function getSyncStatus(): SyncStatus;

    /** Atualiza o status de sincronização */
    public function setSyncStatus(string|SyncStatus $status): self;

    /** Direção da última sync (PUSH/PULL) */
    public function getLastSyncDirection(): ?SyncDirection;

    /** Define a direção da última sync (PUSH/PULL/NULL) */
    public function setLastSyncDirection(SyncDirection|string|null $direction): self;

    /** Hash de conteúdo da última sync (para detecção de alterações) */
    public function getLastSyncHash(): ?string;

    /** Define o hash de conteúdo da última sync */
    public function setLastSyncHash(?string $hash): self;

    /** Conveniência: entidade está sincronizada? */
    public function isSynced(): bool;
}
