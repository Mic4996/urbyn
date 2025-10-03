<?php

namespace App\Bundles\PluginsBundle\Entity\Booking;

use App\Bundles\PluginsBundle\Repository\Booking\CatalogRepository;
use App\Bundles\Workspace\Entity\WorkspaceProfile;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;
use Gedmo\Timestampable\Traits\TimestampableEntity;

#[ORM\Entity(repositoryClass: CatalogRepository::class)]
#[ORM\Table(name: 'plugins_booking__catalog')]
class Catalog
{
    use TimestampableEntity;

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne(targetEntity: WorkspaceProfile::class)]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private ?WorkspaceProfile $workspace = null;

    #[ORM\OneToOne(targetEntity: BookingPluginSettings::class, mappedBy: 'catalog', cascade: ['persist', 'remove'])]
    private ?BookingPluginSettings $settings = null;

    // Itens do catálogo
    #[ORM\OneToMany(mappedBy: 'catalog', targetEntity: BookableItem::class, cascade: ['persist', 'remove'], orphanRemoval: true)]
    private Collection $items;

    public function __construct()
    {
        $this->items = new ArrayCollection();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getWorkspace(): ?WorkspaceProfile
    {
        return $this->workspace;
    }

    public function setWorkspace(?WorkspaceProfile $workspace): self
    {
        $this->workspace = $workspace;
        return $this;
    }

    public function getSettings(): BookingPluginSettings
    {
        return $this->settings ?? new BookingPluginSettings();
    }

    public function setSettings(?BookingPluginSettings $settings): self
    {
        // Define o proprietário do lado inverso da relação se ele existir.
        if ($settings !== null && $settings->getCatalog() !== $this) {
            $settings->setCatalog($this);
        }

        $this->settings = $settings;
        return $this;
    }

    /**
     * @return Collection<int, BookableItem>
     */
    public function getItems(): Collection
    {
        return $this->items;
    }

    public function addItem(BookableItem $item): self
    {
        if (!$this->items->contains($item)) {
            $this->items->add($item);
            $item->setCatalog($this);
        }

        return $this;
    }

    public function removeItem(BookableItem $item): self
    {
        if ($this->items->removeElement($item)) {
            // set the owning side to null (unless already changed)
            if ($item->getCatalog() === $this) {
                $item->setCatalog(null);
            }
        }

        return $this;
    }
    
}
