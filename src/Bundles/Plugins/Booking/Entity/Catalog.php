<?php

namespace App\Bundles\Plugins\Booking\Entity;

use App\Bundles\Plugins\Booking\Repository\CatalogRepository;
use App\Common\Traits\TimestampableTrait;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: CatalogRepository::class)]
#[ORM\Table(name: 'booking__catalog')]
#[ORM\HasLifecycleCallbacks]
class Catalog
{
    use TimestampableTrait;

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\OneToOne(targetEntity: Booking::class, mappedBy: 'catalog', cascade: ['persist', 'remove'])]
    private ?Booking $booking = null;

    // Itens do catálogo
    #[ORM\OneToMany(mappedBy: 'catalog', targetEntity: Item::class, cascade: ['persist', 'remove'], orphanRemoval: true)]
    private Collection $items;

    /**
     * @var Collection<int, Category>
     */
    #[ORM\OneToMany(mappedBy: 'catalog', targetEntity: Category::class, cascade: ['persist', 'remove'])]
    private Collection $categories;

    public function __construct()
    {
        $this->items = new ArrayCollection();
        $this->categories = new ArrayCollection();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getBooking(): ?Booking { return $this->booking; }

    public function setBooking(?Booking $booking): self
    {
        $this->booking = $booking;
        return $this;
    }

    /**
     * @return Collection<int, Item>
     */
    public function getItems(): Collection
    {
        return $this->items;
    }

    public function addItem(Item $item): self
    {
        if (!$this->items->contains($item)) {
            $this->items->add($item);
            $item->setCatalog($this);
        }

        return $this;
    }

    public function removeItem(Item $item): self
    {
        if ($this->items->removeElement($item)) {
            // set the owning side to null (unless already changed)
            if ($item->getCatalog() === $this) {
                $item->setCatalog(null);
            }
        }

        return $this;
    }

    /**
     * @return Collection<int, Category>
     */
    public function getCategories(): Collection
    {
        return $this->categories;
    }

    public function addCategory(Category $category): self
    {
        if (!$this->categories->contains($category)) {
            $this->categories->add($category);
            $category->setCatalog($this);
        }

        return $this;
    }

    public function removeCategory(Category $category): self
    {
        if ($this->categories->removeElement($category)) {
            // Define o lado do proprietário como null (se a relação permitir nullable)
            if ($category->getCatalog() === $this) {
                $category->setCatalog(null);
            }
        }

        return $this;
    }
    
}
