<?php

namespace App\Bundles\PaymentBundle\Traits;

use App\Bundles\PaymentBundle\Enum\SyncDirection;
use App\Bundles\PaymentBundle\Enum\SyncStatus;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

/**
 * Trait padronizada para entidades sincronizáveis com o Stripe.
 *
 * Inclui controle de status, logs de direção, payload, hash e origem.
 * Pode ser usada em qualquer entidade que implemente StripeSyncableInterface.
 */
trait StripeSyncableTrait
{
    #[ORM\Column(type: 'string', length: 255, unique: true, nullable: true)]
    private ?string $stripeId = null;

    #[ORM\Column(type: 'string', length: 20, enumType: SyncStatus::class)]
    private SyncStatus $syncStatus = SyncStatus::LOCAL_ONLY;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE, nullable: true)]
    private ?\DateTimeImmutable $syncedAt = null;

    #[ORM\Column(
        type: 'string',
        length: 10,
        enumType: SyncDirection::class,
        nullable: true
    )]
    private ?SyncDirection $lastSyncDirection = null;

    #[ORM\Column(type: 'string', length: 64, nullable: true)]
    private ?string $lastSyncHash = null; // hash único da operação

    #[ORM\Column(type: 'string', length: 100, nullable: true)]
    private ?string $lastSyncedBy = null; // ex: "cli:stripe:setup" ou "user:42"

    #[ORM\Column(type: 'json', nullable: true)]
    private ?array $lastSyncPayload = null; // snapshot do payload enviado/recebido

    #[ORM\Column(type: 'boolean', options: ['default' => true])]
    private bool $autoSyncEnabled = true; // controle de sync automática em lote

    // ---------------------------------------------------------
    // Interface Implementation
    // ---------------------------------------------------------

    public function getStripeId(): ?string
    {
        return $this->stripeId;
    }

    public function setStripeId(?string $stripeId): self
    {
        $this->stripeId = $stripeId;
        return $this;
    }

    public function getSyncStatus(): SyncStatus
    {
        return $this->syncStatus;
    }

    public function setSyncStatus(string|SyncStatus $status): self
    {
        $this->syncStatus = $status instanceof SyncStatus
            ? $status
            : SyncStatus::from($status);
        return $this;
    }

    public function getSyncedAt(): ?\DateTimeImmutable
    {
        return $this->syncedAt;
    }

    /**
     * Marca a entidade como sincronizada, registrando direção, origem e payload.
     */
    public function markSynced(
        ?SyncDirection $direction = null,
        ?string $initiator = null,
        ?array $payload = null
    ): self {
        $this->syncStatus = SyncStatus::SYNCED;
        $this->syncedAt = new \DateTimeImmutable();
        $this->lastSyncDirection = $direction;
        $this->lastSyncedBy = $initiator;
        $this->lastSyncPayload = $payload;
        $this->lastSyncHash = bin2hex(random_bytes(8)); // Ex: "a3f5b1c9f4d2e6b0"
        return $this;
    }

    public function markUnsynced(): self
    {
        $this->syncStatus = SyncStatus::LOCAL_ONLY;
        $this->syncedAt = null;
        $this->lastSyncDirection = null;
        $this->lastSyncHash = null;
        $this->lastSyncedBy = null;
        $this->lastSyncPayload = null;
        return $this;
    }

    public function needsSync(): bool
    {
        return $this->syncStatus->needsSync();
    }

    public function isSynced(): bool
    {
        return $this->syncStatus === SyncStatus::SYNCED;
    }

    // ---------------------------------------------------------
    // Getters adicionais
    // ---------------------------------------------------------

    public function getLastSyncDirection(): ?SyncDirection
    {
        return $this->lastSyncDirection;
    }

    public function setLastSyncDirection(SyncDirection|string|null $direction): self
    {
        if (is_string($direction)) {
            $direction = SyncDirection::tryFrom($direction);
        }
        $this->lastSyncDirection = $direction;
        return $this;
    }
    
    public function getLastSyncHash(): ?string
    {
        return $this->lastSyncHash;
    }

    public function setLastSyncHash(?string $hash): self
    {
        $this->lastSyncHash = $hash;
        return $this;
    }

    public function getLastSyncedBy(): ?string
    {
        return $this->lastSyncedBy;
    }

    public function getLastSyncPayload(): ?array
    {
        return $this->lastSyncPayload;
    }

    public function setLastSyncPayload(?array $payload): self
    {
        $this->lastSyncPayload = $payload;
        return $this;
    }

    public function isAutoSyncEnabled(): bool
    {
        return $this->autoSyncEnabled;
    }

    public function enableAutoSync(): self
    {
        $this->autoSyncEnabled = true;
        return $this;
    }

    public function disableAutoSync(): self
    {
        $this->autoSyncEnabled = false;
        return $this;
    }
}
