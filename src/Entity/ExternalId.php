<?php

namespace App\Entity;

use App\Repository\ExternalIdRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: ExternalIdRepository::class)]
#[ORM\Table(name: 'user__external_ids')]
#[ORM\HasLifecycleCallbacks]
class ExternalId
{
    public const PROVIDER_STRIPE_CUSTOMER_ID = 'stripe_customer_id';
    public const PROVIDER_TELEGRAM_CHAT = 'telegram_chat';
    public const PROVIDER_WHATSAPP_CODE = 'whatsapp_verification_code';

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne(inversedBy: 'externalIds')]
    #[ORM\JoinColumn(nullable: false)]
    private ?User $user = null;

    /**
     * O nome do sistema/provedor. Ex: 'telegram_chat', 'customer_id', 'stripe_id'.
     */
    #[ORM\Column(length: 100)]
    private ?string $provider = null;

    /**
     * O valor do identificador fornecido pelo sistema externo.
     */
    #[ORM\Column(length: 255)]
    private ?string $identifier = null;

    /**
     * Data da última sincronização ou verificação.
     */
    #[ORM\Column(type: Types::DATETIME_IMMUTABLE)]
    private ?\DateTimeImmutable $syncedAt = null;
    
    /**
     * Facilita a criação de um novo objeto ExternalId.
     */
    public function __construct(string $provider, string $identifier)
    {
        $this->provider = $provider;
        $this->identifier = $identifier;
        $this->syncedAt = new \DateTimeImmutable();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getUser(): ?User
    {
        return $this->user;
    }

    public function setUser(?User $user): static
    {
        $this->user = $user;

        return $this;
    }

    public function getProvider(): ?string
    {
        return $this->provider;
    }

    public function setProvider(string $provider): static
    {
        $this->provider = $provider;

        return $this;
    }

    public function getIdentifier(): ?string
    {
        return $this->identifier;
    }

    public function setIdentifier(string $identifier): static
    {
        $this->identifier = $identifier;

        return $this;
    }

    public function getSyncedAt(): ?\DateTimeImmutable
    {
        return $this->syncedAt;
    }

    public function setSyncedAt(\DateTimeImmutable $syncedAt): static
    {
        $this->syncedAt = $syncedAt;

        return $this;
    }

    public function isExpired(int $minutes = 10): bool
    {
        $expirationLimit = $this->syncedAt->modify(sprintf('+%d minutes', $minutes));
        return new \DateTimeImmutable() > $expirationLimit;
    }

    /**
     * Método útil para atualizar a data de sincronização com um único chamado.
     */
    public function updateSyncDate(): void
    {
        $this->syncedAt = new \DateTimeImmutable();
    }
}