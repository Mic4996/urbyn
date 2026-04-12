<?php

namespace App\Bundles\Plugins\Booking\Entity;

use App\Bundles\Plugins\Booking\Repository\CategoryRepository;
use App\Common\Traits\TimestampableTrait;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity(repositoryClass: CategoryRepository::class)]
#[ORM\Table(name: 'booking__categories')]
#[ORM\HasLifecycleCallbacks]
class Category
{
    use TimestampableTrait;

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 50)]
    #[Assert\NotBlank(message: 'O nome da categoria é obrigatório.')]
    #[Assert\Length(max: 50, maxMessage: 'O nome não pode exceder {{ limit }} caracteres.')]
    private ?string $name = null;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $iconPath = null;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $bannerPath = null;

    #[ORM\Column(length: 255, nullable: true)]
    #[Assert\Regex(
        pattern: '/^(https?:\/\/([^\/]+\.)?urbyn\.com\.br\/|#|\/).*$/i',
        message: 'Apenas URLs do ecossistema Urbyn são permitidas.'
    )]
    private ?string $bannerLink = null;

    /**
     * O Catálogo ao qual esta categoria pertence.
     */
    #[ORM\ManyToOne(targetEntity: Catalog::class, inversedBy: 'categories')]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private ?Catalog $catalog = null;

    /**
     * Categoria Pai (se for uma subcategoria).
     */
    #[ORM\ManyToOne(targetEntity: self::class, inversedBy: 'subcategories')]
    #[ORM\JoinColumn(name: 'parent_id', referencedColumnName: 'id', nullable: true, onDelete: 'CASCADE')]
    private ?self $parent = null;

    #[ORM\Column(options: ["default" => false])]
    private bool $featured = false;

    /**
     * @var Collection<int, Category>
     */
    #[ORM\OneToMany(targetEntity: self::class, mappedBy: 'parent')]
    private Collection $children;

    /**
     * Lista de Subcategorias.
     */
    #[ORM\OneToMany(mappedBy: 'parent', targetEntity: self::class, cascade: ['persist', 'remove'], orphanRemoval: true)]
    private Collection $subcategories;

    /**
     * Itens associados a esta categoria.
     */
    #[ORM\OneToMany(mappedBy: 'category', targetEntity: Item::class)]
    private Collection $items;

    private array $itemsForDisplay = [];

    public function __construct()
    {
        $this->subcategories = new ArrayCollection();
        $this->items = new ArrayCollection();
         $this->children = new ArrayCollection();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getName(): ?string
    {
        return $this->name;
    }

    public function setName(string $name): self
    {
        $this->name = $name;
        return $this;
    }

    public function getIconPath(): ?string
    {
        return $this->iconPath;
    }

    public function setIconPath(?string $iconPath): self
    {
        $this->iconPath = $iconPath;
        return $this;
    }

    public function getDisplayIcon(): ?string { return $this->iconPath ? '/uploads/' . $this->iconPath : $this->iconPath; }

    public function getBannerPath(): ?string
    {
        return $this->bannerPath;
    }

    public function setBannerPath(?string $bannerPath): self
    {
        $this->bannerPath = $bannerPath;
        return $this;
    }

    public function getDisplayBanner(): ?string { return $this->bannerPath ? '/uploads/' . $this->bannerPath : $this->bannerPath; }

    public function getBannerLink(): ?string
    {
        return $this->bannerLink;
    }

    public function setBannerLink(?string $bannerLink): self
    {
        $this->bannerLink = $bannerLink;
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

    public function getParent(): ?self
    {
        return $this->parent;
    }

    public function setParent(?self $parent): self
    {
        // Evita que uma categoria seja pai de si mesma
        if ($parent === $this) {
            return $this;
        }
        
        $this->parent = $parent;
        return $this;
    }

    public function isFeatured(): bool
    {
        return $this->featured;
    }

    public function setFeatured(bool $featured): self
    {
        $this->featured = $featured;
        return $this;
    }

    /**
     * @return Collection<int, self>
     */
    public function getChildren(): Collection
    {
        return $this->children;
    }

    public function addChild(self $child): self
    {
        if (!$this->children->contains($child)) {
            $this->children->add($child);
            $child->setParent($this);
        }
        return $this;
    }

    public function removeChild(self $child): self
    {
        if ($this->children->removeElement($child)) {
            // set the owning side to null (unless already changed)
            if ($child->getParent() === $this) {
                $child->setParent(null);
            }
        }
        return $this;
    }

    /**
     * @return Collection<int, self>
     */
    public function getSubcategories(): Collection
    {
        return $this->subcategories;
    }

    public function addSubcategory(self $subcategory): self
    {
        if (!$this->subcategories->contains($subcategory)) {
            $this->subcategories->add($subcategory);
            $subcategory->setParent($this);
        }
        return $this;
    }

    public function removeSubcategory(self $subcategory): self
    {
        if ($this->subcategories->removeElement($subcategory)) {
            if ($subcategory->getParent() === $this) {
                $subcategory->setParent(null);
            }
        }
        return $this;
    }

    /**
     * @return Collection<int, Item>
     */
    public function getItems(): Collection
    {
        return $this->items;
    }

    /**
     * Helper para verificar se é uma categoria principal (Root).
     */
    public function isRoot(): bool
    {
        return null === $this->parent;
    }

    /**
     * Helper para verificar se possui subcategorias.
     */
    public function hasSubcategories(): bool
    {
        return !$this->subcategories->isEmpty();
    }

    public function setItemsForDisplay(array $items): self
    {
        $this->itemsForDisplay = $items;
        return $this;
    }

    /**
     * @return Item[]
     */
    public function getItemsForDisplay(): array
    {
        return $this->itemsForDisplay;
    }
}