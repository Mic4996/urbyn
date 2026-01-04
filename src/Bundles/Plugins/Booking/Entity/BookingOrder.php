<?php

namespace App\Bundles\Plugins\Booking\Entity;

use App\Bundles\Plugins\Booking\Repository\OrderRepository;
use App\Contracts\HasOrderItemsInterface;
use App\Entity\Abstracts\AbstractOrder;
use App\Traits\HasOrderItemsTrait;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: OrderRepository::class)]
#[ORM\Table(name: 'plugins_booking__orders')]
class BookingOrder extends AbstractOrder implements HasOrderItemsInterface
{
    use HasOrderItemsTrait;

    // Catalog
    #[ORM\ManyToOne(inversedBy: 'orders')]
    #[ORM\JoinColumn(nullable: false)]
    private ?Catalog $catalog = null;

    #[ORM\OneToMany(targetEntity: OrderItem::class, mappedBy: 'order', cascade: ['persist', 'remove'], orphanRemoval: true)]
    protected Collection $items;

    public function __construct()
    {
        $this->initializeItems();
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

    // AddItem e RemoveItem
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
            // set the owning side to null (unless already changed)
            if ($item->getOrder() === $this) {
                $item->setOrder(null);
            }
        }

        return $this;
    }
    
    // --- Rota de gerenciamento da interface ---
    public function getManagerDetailRoute(): string
    {
        return 'booking_manager.orders.details';
    }
}