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

    public ?int $totalFavorites = 0;
    public ?bool $isFavorited = false;

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(type: 'string', length: 20, enumType: ItemUpdateSource::class, options: ['default' => ItemUpdateSource::ADMIN->value])]
    private ItemUpdateSource $lastUpdateSource = ItemUpdateSource::ADMIN;

    #[ORM\ManyToOne(targetEntity: Catalog::class, inversedBy: 'items')]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private ?Catalog $catalog = null;

    /**
     * Relação com a Categoria. 
     * Se for uma subcategoria, o item aponta para ela. 
     * A subcategoria por sua vez conhece seu "pai".
     */
    #[ORM\ManyToOne(targetEntity: Category::class, inversedBy: 'items')]
    #[ORM\JoinColumn(name: 'category_id', referencedColumnName: 'id', nullable: true, onDelete: 'SET NULL')]
    private ?Category $category = null;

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
