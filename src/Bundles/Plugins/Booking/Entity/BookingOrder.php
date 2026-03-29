<?php

namespace App\Bundles\Plugins\Booking\Entity;

use App\Bundles\Core\Entity\Workspace\WorkspaceProfile;
use App\Bundles\Plugins\Booking\Repository\OrderRepository;
use App\Entity\Abstracts\AbstractOrder;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: OrderRepository::class)]
#[ORM\Table(name: 'booking__orders')]
class BookingOrder extends AbstractOrder
{
    #[ORM\ManyToOne(inversedBy: 'orders')]
    #[ORM\JoinColumn(name: 'catalog_id', referencedColumnName: 'id', nullable: true, onDelete: 'SET NULL')]
    private ?Catalog $catalog = null;

    /**
     * Definimos a coleção aqui. A AbstractOrder já exige o método getItems()
     */
    #[ORM\OneToMany(mappedBy: 'order', targetEntity: OrderItem::class, cascade: ['persist', 'remove'], orphanRemoval: true)]
    protected Collection $items;

    public function __construct()
    {
        parent::__construct(); // Importante para inicializar logs e pagamentos da AbstractOrder
        $this->items = new ArrayCollection();
    }

    public function getCatalog(): ?Catalog
    {
        return $this->catalog;
    }

    public function setCatalog(?Catalog $catalog): static
    {
        $this->catalog = $catalog;
        return $this;
    }

    /**
     * @return Collection<int, OrderItem>
     */
    public function getItems(): Collection
    {
        return $this->items;
    }

    public function addItem(OrderItem $item): static
    {
        if (!$this->items->contains($item)) {
            $this->items->add($item);
            $item->setOrder($this);
        }
        return $this;
    }

    public function removeItem(OrderItem $item): static
    {
        if ($this->items->removeElement($item)) {
            if ($item->getOrder() === $this) {
                $item->setOrder(null);
            }
        }
        return $this;
    }

    public function getWorkspace(): WorkspaceProfile
    {
        return $this->catalog->getBooking()->getWorkspace();
    }

    public function getManagerDetailRoute(): string
    {
        return 'booking_manager.orders.details';
    }
}