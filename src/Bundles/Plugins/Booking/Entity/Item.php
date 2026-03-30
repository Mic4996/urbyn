<?php

namespace App\Bundles\Plugins\Booking\Entity;

use App\Bundles\Core\Entity\Contract\PriceableInterface;
use App\Bundles\Core\Entity\Traits\Item\{
    ItemIdentityTrait,
    ItemLogisticsTrait,
    ItemQuantityTrait,
    PriceTrait
};
use App\Bundles\Plugins\Booking\Enum\ItemUpdateSource;
use App\Bundles\Plugins\Booking\Repository\ItemRepository;
use App\Common\Traits\TimestampableTrait;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: ItemRepository::class)]
#[ORM\Table(name: 'booking__items')]
#[ORM\HasLifecycleCallbacks]
class Item implements PriceableInterface
{
    use TimestampableTrait;
    use ItemIdentityTrait;
    use ItemQuantityTrait;
    use ItemLogisticsTrait;
    use PriceTrait;

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(type: 'string', length: 20, enumType: ItemUpdateSource::class, options: ['default' => ItemUpdateSource::ADMIN->value])]
    private ItemUpdateSource $lastUpdateSource = ItemUpdateSource::ADMIN;

    #[ORM\ManyToOne(targetEntity: Catalog::class, inversedBy: 'items')]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private ?Catalog $catalog = null;

    #[ORM\OneToMany(mappedBy: "item", targetEntity: ItemColor::class, cascade: ["persist", "remove"], orphanRemoval: true)]
    private iterable $colors;

    #[ORM\OneToMany(mappedBy: "item", targetEntity: ItemSize::class, cascade: ["persist", "remove"], orphanRemoval: true)]
    private iterable $sizes;

    /**
     * Relação com a Categoria. 
     * Se for uma subcategoria, o item aponta para ela. 
     * A subcategoria por sua vez conhece seu "pai".
     */
    #[ORM\ManyToOne(targetEntity: Category::class, inversedBy: 'items')]
    #[ORM\JoinColumn(name: 'category_id', referencedColumnName: 'id', nullable: true, onDelete: 'SET NULL')]
    private ?Category $category = null;

    public function __construct()
    {
        $this->colors = new ArrayCollection();
        $this->sizes = new ArrayCollection();
    }

    // --- PriceableInterface ----
    public function getBasePriceCents(): int
    {
        return $this->unitAmount; // PriceTrait
    }
    // end --- PriceableInterface ---

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getLastUpdateSource(): ItemUpdateSource 
    { 
        return $this->lastUpdateSource; 
    }

    public function setLastUpdateSource(ItemUpdateSource $source): self 
    { 
        $this->lastUpdateSource = $source; 
        return $this; 
    }

    public function getCatalog(): ?Catalog
    {
        return $this->catalog;
    }

    public function setCatalog(?Catalog $catalog): self
    {
        $this->catalog = $catalog;
        return $this;
    }

    public function getColors(): Collection
    {
        return $this->colors;
    }

    public function addColor(ItemColor $color): self
    {
        if (!$this->colors->contains($color)) {
            $this->colors->add($color);
        }
        return $this;
    }

    public function removeColor(ItemColor $color): self
    {
        $this->colors->removeElement($color);
        return $this;
    }

    public function getSizes(): Collection
    {
        return $this->sizes;
    }

    public function addSize(ItemSize $size): self
    {
        if (!$this->sizes->contains($size)) {
            $this->sizes->add($size);
        }
        return $this;
    }

    public function removeSize(ItemSize $size): self
    {
        $this->sizes->removeElement($size);
        return $this;
    }
    
    public function getCategory(): ?Category
    {
        return $this->category;
    }

    public function setCategory(?Category $category): self
    {
        $this->category = $category;
        return $this;
    }
}
