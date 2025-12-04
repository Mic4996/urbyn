<?php

namespace App\Bundles\PaymentBundle\Entity;

use App\Bundles\PaymentBundle\Contract\StripeSyncableInterface;
use App\Bundles\PaymentBundle\Enum\EntitlementType;
use App\Bundles\PaymentBundle\Repository\EntitlementRepository;
use App\Bundles\PaymentBundle\Traits\StripeSyncableTrait;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: EntitlementRepository::class)]
#[ORM\Table(name: 'payment_bundle__entitlement')]
class Entitlement implements StripeSyncableInterface
{
    use StripeSyncableTrait;

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(type: 'integer')]
    private ?int $id = null;

    #[ORM\Column(type: 'string', length: 100)]
    private string $lookupKey; // identificador ex: "install_plugins"

    #[ORM\Column(type: 'string', length: 150)]
    private string $name;

    #[ORM\Column(type: 'string', length: 255, nullable: true)]
    private ?string $description = null;

    #[ORM\Column(type: 'string', length: 50, enumType: EntitlementType::class)]
    private EntitlementType $type;

    #[ORM\Column(type: 'json', nullable: true)]
    private ?array $value = null;

    // Indica se o entitlement está ativo ou inativo no sistema
    #[ORM\Column(type: 'boolean', options: ['default' => true])]
    private bool $active = true;

    // Indica se o entitlement está arquivado no stripe
    #[ORM\Column(type: 'boolean', options: ['default' => false])]
    private bool $archived = false;

    #[ORM\Column(type: 'json', nullable: true)]
    private ?array $metadata = null;

    #[ORM\Column(type: 'datetime_immutable')]
    private \DateTimeImmutable $createdAt;

    #[ORM\Column(type: 'datetime_immutable', nullable: true)]
    private ?\DateTimeImmutable $updatedAt = null;

/*     #[ORM\OneToMany(
        mappedBy: 'entitlement',
        targetEntity: Product::class,
        cascade: ['persist', 'remove'],
        orphanRemoval: true
    )]
    private Collection $products; */
    #[ORM\ManyToMany(targetEntity: Product::class, mappedBy: 'entitlements')] 
    private Collection $products;

    public function __construct()
    {
        $this->createdAt = new \DateTimeImmutable();
        $this->updatedAt = new \DateTimeImmutable();
        $this->products = new ArrayCollection();
        $this->metadata = [];
    }

    // ---------------------------------------------------------
    // Getters / Setters
    // ---------------------------------------------------------

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getLookupKey(): string
    {
        return $this->lookupKey;
    }

    public function setLookupKey(string $lookupKey): self
    {
        $this->lookupKey = $lookupKey;
        return $this->touch();
    }

    public function getName(): string
    {
        return $this->name;
    }

    public function setName(string $name): self
    {
        $this->name = $name;
        return $this->touch();
    }

    public function getDescription(): ?string
    {
        return $this->description;
    }

    public function setDescription(?string $description): self
    {
        $this->description = $description;
        return $this->touch();
    }

    public function getType(): EntitlementType
    {
        return $this->type;
    }

    public function setType(EntitlementType $type): self
    {
        $this->type = $type;
        return $this->touch();
    }

    public function getValue(): ?array
    {
        return $this->value;
    }

    public function setValue(?array $value): self
    {
        $this->value = $value;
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

    public function isArchived(): bool
    {
        return $this->archived;
    }

    public function setArchived(bool $archived): self
    {
        $this->archived = $archived;
        return $this->touch();
    }

    // ---------------------------------------------------------
    // Metadata
    // ---------------------------------------------------------

    public function getMetadata(): ?array
    {
        return $this->metadata;
    }

    public function setMetadata(?array $metadata): self
    {
        $this->metadata = $metadata;
        return $this->touch();
    }

    public function setMetadataValue(string $key, mixed $value): self
    {
        $this->metadata[$key] = $value;
        return $this->touch();
    }

    public function getMetadataValue(string $key, mixed $default = null): mixed
    {
        return $this->metadata[$key] ?? $default;
    }

    // ---------------------------------------------------------
    // Product relationship
    // ---------------------------------------------------------

    /**
     * @return Collection<int, Product>
     */
    public function getProducts(): Collection
    {
        return $this->products;
    }

    public function addProduct(Product $product): self
    {
        if (!$this->products->contains($product)) {
            $this->products->add($product);
            $product->addEntitlement($this);
        }
        return $this->touch();
    }

    public function removeProduct(Product $product): self
    {
        if ($this->products->removeElement($product)) {
            if ($product->getEntitlements()->contains($this)) {
                $product->removeEntitlement($this);
            }
        }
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
            '%s (%s)',
            $this->name,
            $this->lookupKey
        );
    }
}
