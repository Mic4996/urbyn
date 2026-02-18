<?php

namespace App\Bundles\Plugins\Booking\Entity;

use App\Bundles\Core\Contracts\Platform\ShoppingCartInterface;
use App\Bundles\Core\Entity\Workspace\WorkspaceProfile;
use App\Bundles\Plugins\Booking\Repository\ShoppingListRepository;
use App\Common\Traits\TimestampableTrait;
use App\Entity\User;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: ShoppingListRepository::class)]
#[ORM\Table(name: "booking__shopping_list")]
#[ORM\HasLifecycleCallbacks]
class ShoppingList implements ShoppingCartInterface
{
    use TimestampableTrait;

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne(targetEntity: Booking::class, inversedBy: 'shoppingLists')]
    #[ORM\JoinColumn(name: 'booking_id', referencedColumnName: 'id', nullable: false, onDelete: 'CASCADE')]
    private Booking $booking;

    #[ORM\ManyToOne(targetEntity: User::class)]
    #[ORM\JoinColumn(nullable: true, onDelete: 'CASCADE')]
    private ?User $customer = null;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $sessionId = null;

    #[ORM\OneToMany(mappedBy: 'shoppingList', targetEntity: ShoppingListItem::class, cascade: ['persist', 'remove'], orphanRemoval: true)]
    private Collection $items;

    public function __construct()
    {
        $this->items = new ArrayCollection();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getBooking(): Booking { return $this->booking; }
    public function setBooking(Booking $booking): self { $this->booking = $booking; return $this; }

    public function getCustomer(): ?User { return $this->customer; }
    public function setCustomer(?User $customer): self { $this->customer = $customer; return $this; }

    public function getSessionId(): ?string { return $this->sessionId; }
    public function setSessionId(?string $sessionId): self { $this->sessionId = $sessionId; return $this; }

    public function addItem(ShoppingListItem $item): static
    {
        if (!$this->items->contains($item)) {
            $this->items->add($item);
            $item->setShoppingList($this);
        }

        return $this;
    }

    /**
     * Calcula o valor total dos ITENS da lista de compras em centavos.
     * Agora reflete corretamente o método dinâmico da ShoppingListItem.
     */
    public function getItemsTotalCents(): int
    {
        $total = 0;
        foreach ($this->items as $item) {
            // Chamamos o novo método que calcula (Preço + Variações) * Quantidade
            $total += $item->getTotal(); 
        }
        return $total;
    }

     /**
     * Auxiliares para exibição em float
     */
    public function getItemsTotalAsFloat(): float { return $this->getItemsTotalCents() / 100; }
    

    // --- Interface ShoppingCartInterface
    /**
     * @return WorkspaceProfile
     */
    public function getWorkspace(): WorkspaceProfile { return $this->booking->getWorkspace(); }
    /**
     * @return ?User
     */
    public function getUser(): ?User { return $this->customer; }
    /**
     * @return Collection<int, ShoppingListItem>
     */
    public function getItems(): Collection { return $this->items; }
    public function getSubtotal(): int { return $this->getItemsTotalCents(); }
    public function getTotal(): int { return $this->getItemsTotalCents(); }
    public function getItemsCount(): int { return $this->items->count(); }
    // end --- Interface ShoppingCartInterface

}