<?php

namespace App\Bundles\Plugins\Booking\Entity;

use App\Bundles\Core\Contracts\Platform\ShoppingCartItemInterface;
use App\Bundles\Plugins\Booking\Repository\ShoppingListItemRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: ShoppingListItemRepository::class)]
#[ORM\Table(name: 'booking__shopping_list_item')]
class ShoppingListItem implements ShoppingCartItemInterface
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne(targetEntity: Item::class)]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private Item $item;

    #[ORM\ManyToOne(targetEntity: ShoppingList::class, inversedBy: 'items')]
    #[ORM\JoinColumn(nullable: false)]
    private ShoppingList $shoppingList;

    /**
     * Quantidade armazenada como inteiro.
     * Unidades (un): Valor absoluto.
     * Peso (kg): Valor em gramas.
     */
    #[ORM\Column(type: Types::INTEGER, name: 'quantity', options: ["default" => 0])]
    private int $quantity = 0;

    #[ORM\Column(type: 'boolean', options: ['default' => false])]
    private bool $isCustomQuantity = false;

    #[ORM\ManyToOne(targetEntity: ItemColor::class)]
    #[ORM\JoinColumn(nullable: true)]
    private ?ItemColor $itemColor = null;

    #[ORM\ManyToOne(targetEntity: ItemSize::class)]
    #[ORM\JoinColumn(nullable: true)]
    private ?ItemSize $itemSize = null;

    public function getId(): ?int { return $this->id; }

    public function getItem(): Item { return $this->item; }
    public function setItem(Item $item): self { $this->item = $item; return $this; }

    public function getShoppingList(): ShoppingList { return $this->shoppingList; }
    public function setShoppingList(ShoppingList $shoppingList): self { $this->shoppingList = $shoppingList; return $this; }

    public function getQuantity(): int { return $this->quantity; }
    public function setQuantity(int $quantity): self { $this->quantity = $quantity; return $this; }

    public function isCustomQuantity(): bool { return $this->isCustomQuantity; }
    public function setCustomQuantity(bool $isCustomQuantity): self { $this->isCustomQuantity = $isCustomQuantity; return $this; }

    public function getItemColor(): ?ItemColor { return $this->itemColor; }
    public function setItemColor(?ItemColor $itemColor): self { $this->itemColor = $itemColor; return $this; }

    public function getItemSize(): ?ItemSize { return $this->itemSize; }
    public function setItemSize(?ItemSize $itemSize): self { $this->itemSize = $itemSize; return $this; }

    /**
     * Retorna o preço de uma unidade (ou 1kg) com todas as variações aplicadas.
     */
    public function getEffectiveUnitPrice(): int 
    {
        $total = $this->getItem()->getBasePriceCents();

        if ($this->itemColor !== null) {
            $total += $this->itemColor->getPriceModifierCents();
        }

        if ($this->itemSize !== null) {
            $total += $this->itemSize->getPriceModifierCents();
        }

        return $total;
    }

    /**
     * Versão float para exibição rápida ou cálculos simples na View.
     */
    public function getEffectiveUnitPriceAsFloat(): float 
    {
        return $this->getEffectiveUnitPrice() / 100;
    }

    public function getTotal(): int 
    {
       $unitPrice = $this->getEffectiveUnitPrice();

        // Se for quilo, a quantidade (gramas) deve ser dividida por 1000 para achar o valor real
        if ($this->getItem()->getUnitType()->isKilogram()) {
            $realQuantity = $this->getQuantity() / 1000;
            return (int) round($realQuantity * $unitPrice);
        }

        return $this->getQuantity() * $unitPrice;
    }

    public function getTotalAsFloat(): float
    {
        return (float) $this->getTotal() / 100;
    }

    // --- Interface ShoppingCartItemInterface
    public function isPickup(): bool { return $this->getItem()->isAvailableForPickup(); }
    public function isDelivery(): bool { return $this->getItem()->isAvailableForDelivery(); }
    // end --- Interface ShoppingCartItemInterface
    
}