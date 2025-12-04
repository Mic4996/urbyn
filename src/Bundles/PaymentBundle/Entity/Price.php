<?php

namespace App\Bundles\PaymentBundle\Entity;

use App\Bundles\PaymentBundle\Contract\StripeSyncableInterface;
use App\Bundles\PaymentBundle\Entity\Embedded\RecurringOptions;
use App\Bundles\PaymentBundle\Enum\TaxBehavior;
use App\Bundles\PaymentBundle\Traits\StripeSyncableTrait;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
#[ORM\Table(name: 'payment_bundle__price')]
class Price implements StripeSyncableInterface
{
    use StripeSyncableTrait;

    #[ORM\Id]
    #[ORM\GeneratedValue(strategy: 'AUTO')]
    #[ORM\Column(type: 'integer')]
    private ?int $id = null;

    /**
     * Código da moeda (ISO 4217)
     */
    #[ORM\Column(type: 'string', length: 3, options: ['default' => 'brl'])]
    private string $currency = 'brl';
    
    /**
     * Apelido do preço (nickname).
     */
    #[ORM\Column(type: 'string', length: 255, nullable: true)]
    private ?string $nickname = null;

    /**
     * Status de ativação do preço.
     */
    #[ORM\Column(type: 'boolean', options: ['default' => true])]
    private bool $active = true;

    /**
     * Configurações de recorrência (mensal, anual, etc.).
     */
    #[ORM\Embedded(class: RecurringOptions::class)]
    private RecurringOptions $recurring;

    /**
     * Comportamento fiscal (inclusive, exclusive, unspecified).
     */
    #[ORM\Column(
        type: 'string',
        length: 20,
        enumType: TaxBehavior::class,
        options: ['default' => TaxBehavior::UNSPECIFIED->value]
    )]
    private TaxBehavior $taxBehavior = TaxBehavior::UNSPECIFIED;

    /**
     * Valor unitário em centavos (ex: R$10,00 = 1000).
     */
    #[ORM\Column(type: 'integer', options: ['default' => 0])]
    private int $unitAmount = 0;

    /**
     * Metadados adicionais (chave-valor) para uso interno.
     */
    #[ORM\Column(type: 'json', nullable: true)]
    private ?array $metadata = null;

    #[ORM\ManyToOne(targetEntity: Product::class, inversedBy: 'prices', cascade: ['persist'])]
    #[ORM\JoinColumn(nullable: true, onDelete: 'SET NULL')]
    private ?Product $product = null;
    
    #[ORM\Column(type: Types::DATETIME_IMMUTABLE)]
    private \DateTimeImmutable $createdAt;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE, nullable: true)]
    private ?\DateTimeImmutable $updatedAt = null;

    public function __construct()
    {
        $now = new \DateTimeImmutable();
        $this->createdAt = $now;
        $this->updatedAt = $now;
        $this->recurring = new RecurringOptions();
        $this->metadata = [];
    }

    // ---------------------------------------------------------
    // Basic Getters / Setters
    // ---------------------------------------------------------

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getStripeId(): ?string
    {
        return $this->stripeId;
    }

    public function setStripeId(?string $stripeId): self
    {
        $this->stripeId = $stripeId;
        return $this;
    }

    public function getCurrency(): string
    {
        return $this->currency;
    }

    public function setCurrency(string $currency): self
    {
        $this->currency = strtolower($currency);
        return $this->touch();
    }

    public function getNickname(): ?string
    {
        return $this->nickname;
    }

    public function setNickname(?string $nickname): self
    {
        $this->nickname = $nickname;
        return $this->touch();
    }

    public function isActive(): bool
    {
        return $this->active;
    }

    public function setActive(bool $active): self
    {
        $this->active = $active;
        return $this->touch();
    }

    public function getRecurring(): RecurringOptions
    {
        return $this->recurring;
    }

    public function setRecurring(RecurringOptions $recurring): self
    {
        $this->recurring = $recurring;
        return $this->touch();
    }

    public function getTaxBehavior(): TaxBehavior
    {
        return $this->taxBehavior;
    }

    public function setTaxBehavior(string|TaxBehavior|null $taxBehavior): self
    {
        if (is_string($taxBehavior)) {
            $taxBehavior = TaxBehavior::from($taxBehavior);
        }
        $this->taxBehavior = $taxBehavior ?? TaxBehavior::UNSPECIFIED;
        return $this->touch();
    }

    public function getUnitAmount(): int
    {
        return $this->unitAmount;
    }

    public function setUnitAmount(int $unitAmount): self
    {
        $this->unitAmount = $unitAmount;
        return $this->touch();
    }

    public function getMetadata(): ?array
    {
        return $this->metadata;
    }

    public function setMetadata(?array $metadata): self
    {
        $this->metadata = $metadata;
        return $this->touch();
    }

    public function getMetadataValue(string $key, mixed $default = null): mixed
    {
        return $this->metadata[$key] ?? $default;
    }

    public function setMetadataValue(string $key, mixed $value): self
    {
        $this->metadata[$key] = $value;
        return $this->touch();
    }

    public function getProduct(): ?Product
    {
        return $this->product;
    }

    public function setProduct(?Product $product): self
    {
        $this->product = $product;
        return $this->touch();
    }

    // ---------------------------------------------------------
    // Timestamps
    // ---------------------------------------------------------

    public function getCreatedAt(): \DateTimeImmutable
    {
        return $this->createdAt;
    }

    public function getUpdatedAt(): ?\DateTimeImmutable
    {
        return $this->updatedAt;
    }

    private function touch(): self
    {
        $this->updatedAt = new \DateTimeImmutable();
        return $this;
    }

    // ---------------------------------------------------------
    // Utility
    // ---------------------------------------------------------

    public function __toString(): string
    {
        return sprintf(
            'Price %s (%s %0.2f)',
            $this->stripeId ?? 'local',
            strtoupper($this->currency),
            $this->unitAmount / 100
        );
    }
}
