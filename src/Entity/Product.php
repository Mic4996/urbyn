<?php

namespace App\Entity;

use App\Enum\ProductProfileType;
use App\Repository\ProductRepository;
use Doctrine\ORM\Mapping as ORM;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\Types\Types;

#[ORM\Entity(repositoryClass: ProductRepository::class)]
#[ORM\Table(name: 'products')]
#[ORM\UniqueConstraint(name: 'productId_unique', columns: ['productId'])]
#[ORM\HasLifecycleCallbacks]
class Product
{
    #[ORM\Id]
    #[ORM\Column(type: 'integer', name: 'id')]
    #[ORM\GeneratedValue(strategy: 'AUTO')]
    private ?int $id = null;

    /**
     * ID do produto na Stripe.
     * - Esse ID é utilizado para identificar o produto na Stripe e deve ser único.
     * @var string
     */
    #[ORM\Column(type: 'string', name: 'productId', length: 255, unique: true)]
    private string $productId;

    /**
     * Se o produto está ativo ou não.
     * - Esse campo é utilizado para controlar se o produto está disponível para compra ou não.
     *  @var bool
     */
    #[ORM\Column(type: 'boolean', name: 'active', options: ['default' => true])]
    private bool $active = true;
    
    /**
     * Nome do produto.
     * @var string
     */
    #[ORM\Column(type: 'string', name: 'name', length: 255)]
    private string $name;

    /**
     * Descrição do produto.
     * @var string|null
     */
    #[ORM\Column(type: 'text', name: 'description', nullable: true)]
    private ?string $description = null;

    /**
     * Meta dados do produto.
     * - Esse campo é utilizado para armazenar informações adicionais sobre o produto, como tags, categorias, etc.
     * 
     * @var array|null
     */
    #[ORM\Column(type: 'json', name: 'metadata', nullable: true)]
    private ?array $metadata = null;

    /**
     * Código de taxa do produto.
     * - Esse campo é utilizado para armazenar o código de taxa do produto, que pode ser utilizado para calcular impostos ou taxas adicionais.
     * 
     * @var string|null
     */
    #[ORM\Column(type: 'string', name: 'taxCode', length: 255, nullable: true)]
    private ?string $taxCode = null;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE, name: 'created')]
    private \DateTimeImmutable $created;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE, name: 'updated')]
    private \DateTimeImmutable $updated;

    #[ORM\OneToOne(mappedBy: 'product', targetEntity: Price::class, cascade: ['persist'])]
    private ?Price $price = null;

    #[ORM\Column(type: 'string', name: 'productProfileType', enumType: ProductProfileType::class, length: 255)]
    private ProductProfileType $productProfileType;

    #[ORM\OneToMany(
        mappedBy: 'product',
        targetEntity: ProductFeature::class,
        cascade: ['persist', 'remove'],
        orphanRemoval: true
    )]
    private Collection $productFeatures;

    public function __construct() {
        $this->productFeatures = new ArrayCollection();
        $now = new \DateTimeImmutable();
        $this->created = $now;
        $this->updated = $now;
    }

    #[ORM\PrePersist]
    public function onPrePersist(): void
    {
        $now = new \DateTimeImmutable();
        $this->created = $now;
        $this->updated = $now;
    }

    #[ORM\PreUpdate]
    public function onPreUpdate(): void
    {
        $this->updated = new \DateTimeImmutable();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    /**
     * @return string
     */
    public function getProductId(): string
    {
        return $this->productId;
    }

    /**
     * @param string $productId
     * @return self
     */
    public function setProductId(string $productId): self
    {
        $this->productId = $productId;
        return $this;
    }

    /**
     * @return bool
     */
    public function isActive(): bool
    {
        return $this->active;
    }

    /**
     * @param bool $active
     * @return self
     */
    public function setActive(bool $active): self
    {
        $this->active = $active;
        return $this;
    }

    /**
     * @return string
     */
    public function getName(): string
    {
        return $this->name;
    }

    /**
     * @param string $name
     * @return self
     */
    public function setName(string $name): self
    {
        $this->name = $name;
        return $this;
    }

    /**
     * @return ProductProfileType
     */
    public function getProductProfileType(): ProductProfileType
    {
        return $this->productProfileType;
    }

    /**
     * @param ProductProfileType|string $productProfileType
     * @return self
     */
    public function setProductProfileType(ProductProfileType|string $productProfileType): self
    {
        if (is_string($productProfileType)) {
            $converted = ProductProfileType::tryFrom($productProfileType);
            if ($converted === null) {
                throw new \InvalidArgumentException("O tipo do perfil do produto '{$productProfileType}' é inválido.");
            }
            $productProfileType = $converted;
        }

        $this->productProfileType = $productProfileType;
        return $this;
    }


    /**
     * @return string|null
     */
    public function getDescription(): ?string
    {
        return $this->description;
    }

    /**
     * @param string|null $description
     * @return self
     */
    public function setDescription(?string $description): self
    {
        $this->description = $description;
        return $this;
    }

    /**
     * @return array|null
     */
    public function getMetadata(): ?array
    {
        return $this->metadata;
    }

    /**
     * @param array|null $metadata
     * @return self
     */
    public function setMetadata(?array $metadata): self
    {
        $this->metadata = $metadata;
        return $this;
    }

    /**
     * @return string|null
     */
    public function getTaxCode(): ?string
    {
        return $this->taxCode;
    }

    /**
     * @param string|null $taxCode
     * @return self
     */
    public function setTaxCode(?string $taxCode): self
    {
        $this->taxCode = $taxCode;
        return $this;
    }

    /**
     * @return \DateTimeImmutable
     */
    public function getCreated(): \DateTimeImmutable
    {
        return $this->created;
    }

    /**
     * @param \DateTimeImmutable $created
     * @return self
     */
    public function setCreated(\DateTimeImmutable $created): self
    {
        $this->created = $created;
        return $this;
    }

    /**
     * @return \DateTimeImmutable
     */
    public function getUpdated(): \DateTimeImmutable
    {
        return $this->updated;
    }

    /**
     * @param \DateTimeImmutable $updated
     * @return self
     */
    public function setUpdated(\DateTimeImmutable $updated): self
    {
        $this->updated = $updated;
        return $this;
    }
    
    /**
     * @return Price|null
     */
    public function getPrice(): ?Price
    {
        return $this->price;
    }

    /**
     * @param Price|null $price
     * @return self
     */
    public function setPrice(?Price $price): self
    {
        $this->price = $price;
        if($price){
            $price->setProduct($this);
        }
        return $this;
    }


    public function getProductFeatures(): Collection
    {
        return $this->productFeatures;
    }

    public function addProductFeature(ProductFeature $productFeature): self
    {
        if (!$this->productFeatures->contains($productFeature)) {
            $this->productFeatures[] = $productFeature;
            $productFeature->setProduct($this);
        }

        return $this;
    }

    public function removeProductFeature(ProductFeature $productFeature): self
    {
        if ($this->productFeatures->removeElement($productFeature)) {
            // Set the owning side to null
            if ($productFeature->getProduct() === $this) {
                $productFeature->setProduct(null);
            }
        }

        return $this;
    }

}