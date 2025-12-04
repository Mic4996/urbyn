<?php

namespace App\Bundles\PaymentBundle\Entity;

use App\Bundles\PaymentBundle\Contract\StripeSyncableInterface;
use App\Bundles\PaymentBundle\Repository\ProductRepository;
use App\Bundles\PaymentBundle\Traits\StripeSyncableTrait;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: ProductRepository::class)]
#[ORM\Table(name: 'payment_bundle__product')]
class Product implements StripeSyncableInterface
{
    use StripeSyncableTrait;

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(type: 'integer')]
    private ?int $id = null;

    #[ORM\Column(type: 'string', length: 150)]
    private string $name;

    #[ORM\Column(type: 'text', nullable: true)]
    private ?string $description = null;

    #[ORM\Column(type: 'boolean')]
    private bool $active = true;

    #[ORM\Column(type: 'json', nullable: true)]
    private ?array $metadata = null;

    #[ORM\Column(type: 'json', nullable: true)]
    private ?array $marketingFeatures = null;

    #[ORM\ManyToOne(targetEntity: Price::class, cascade: ['persist'])]
    #[ORM\JoinColumn(nullable: true, onDelete: 'SET NULL')]
    private ?Price $defaultPrice = null;

    /**
     * Lista de preços associados a este produto.
     *
     * @var Collection<int, Price>
     */
    #[ORM\OneToMany(
        mappedBy: 'product',
        targetEntity: Price::class,
        cascade: ['persist'],
        orphanRemoval: false
    )]
    private Collection $prices;

/*     #[ORM\OneToMany(
        mappedBy: 'product',
        targetEntity: Entitlement::class,
        cascade: ['persist', 'remove'],
        orphanRemoval: true
    )]
    private Collection $entitlements; */
    #[ORM\ManyToMany(targetEntity: Entitlement::class, inversedBy: 'products')]
    #[ORM\JoinTable(name: 'payment_bundle__product_entitlement')]
    private Collection $entitlements;

    #[ORM\Column(type: 'datetime_immutable')]
    private \DateTimeImmutable $createdAt;

    #[ORM\Column(type: 'datetime_immutable', nullable: true)]
    private ?\DateTimeImmutable $updatedAt = null;

    public function __construct(string $name, array $metadata, ?string $description = null)
    {
        $this->name = $name;
        $this->metadata = $metadata;
        $this->description = $description;
        $this->createdAt = new \DateTimeImmutable();
        $this->entitlements = new ArrayCollection();
        $this->prices = new ArrayCollection();
    }

    // ---------------------------------------------------------
    // Basic Getters / Setters
    // ---------------------------------------------------------

    public function getId(): ?int
    {
        return $this->id;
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

    public function isActive(): bool
    {
        return $this->active;
    }

    public function setActive(bool $active): self
    {
        $this->active = $active;
        return $this->touch();
    }

    // ---------------------------------------------------------
    // Metadata helpers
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

    public function getMetadataValue(string $key, mixed $default = null): mixed
    {
        return $this->metadata[$key] ?? $default;
    }

    public function setMetadataValue(string $key, mixed $value): self
    {
        $this->metadata[$key] = $value;
        return $this->touch();
    }

    public function getMarketingFeatures(): ?array
    {
        return $this->marketingFeatures;
    }

    public function setMarketingFeatures(?array $marketingFeatures): self
    {
        $this->marketingFeatures = $marketingFeatures;
        return $this->touch();
    }

    // ---------------------------------------------------------
    // Price relationship
    // ---------------------------------------------------------
    
    public function getDefaultPrice(): ?Price
    {
        return $this->defaultPrice;
    }

    public function setDefaultPrice(?Price $price): self
    {
        $this->defaultPrice = $price;
        return $this;
    }

    /**
     * @return Collection<int, Price>
     */
    public function getPrices(): Collection
    {
        return $this->prices;
    }

    public function addPrice(Price $price): self
    {
        if (!$this->prices->contains($price)) {
            $this->prices->add($price);
            $price->setProduct($this);
        }
        return $this->touch();
    }

    public function removePrice(Price $price): self
    {
        if ($this->prices->removeElement($price)) {
            // set the owning side to null (unless already changed)
            if ($price->getProduct() === $this) {
                $price->setProduct(null);
            }
        }
        return $this->touch();
    }
    
/*     public function getPrice(): ?Price
    {
        return $this->price;
    }

    public function setPrice(?Price $price): self
    {
        $this->price = $price;
        if ($price && $price->getProduct() !== $this) {
            $price->setProduct($this);
        }
        return $this->touch();
    } */

    // ---------------------------------------------------------
    // Entitlement relationship
    // ---------------------------------------------------------

    /**
     * @return Collection<int, Entitlement>
     */
    public function getEntitlements(): Collection
    {
        return $this->entitlements;
    }

    public function addEntitlement(Entitlement $entitlement): self
    {
        if (!$this->entitlements->contains($entitlement)) {
            $this->entitlements->add($entitlement);
            $entitlement->addProduct($this);
        }
        return $this->touch();
    }

    public function removeEntitlement(Entitlement $entitlement): self
    {
        if ($this->entitlements->removeElement($entitlement)) {
            // set the owning side to null (unless already changed)
            if ($entitlement->getProducts()->contains($this)) {
                $entitlement->removeProduct($this);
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

    public function setUpdatedAt(?\DateTimeImmutable $updatedAt): self
    {
        $this->updatedAt = $updatedAt;
        return $this;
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
            '%s [%s]',
            $this->name,
            $this->stripeId ?? 'sem sync'
        );
    }
}
