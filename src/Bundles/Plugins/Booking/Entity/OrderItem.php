<?php

namespace App\Bundles\Plugins\Booking\Entity;

use App\Bundles\PaymentBundle\Contract\PayableItemInterface;
use App\Bundles\Plugins\Booking\Repository\OrderRepository;
use App\Enum\UnitType;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: OrderRepository::class)]
#[ORM\Table(name: 'plugins_booking__order_items')]
class OrderItem implements PayableItemInterface
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne(targetEntity: Item::class)]
    #[ORM\JoinColumn(nullable: true, onDelete: 'SET NULL')]
    private ?Item $item = null;

    #[ORM\ManyToOne(targetEntity: BookingOrder::class, inversedBy: 'items')]
    #[ORM\JoinColumn(nullable: false)]
    private ?BookingOrder $order = null;

    #[ORM\Column(type: Types::STRING, name: 'item_name', length: 255)]
    private string $itemName;

    #[ORM\Column(length: 255, enumType: UnitType::class)]
    private UnitType $unitType;

    #[ORM\Column(type: Types::INTEGER, options: ["default" => 0])]
    private int $quantity = 0;

    #[ORM\Column(type: Types::INTEGER, options: ["default" => 0])]
    private int $unitPriceCents = 0;

    #[ORM\ManyToOne(targetEntity: ItemColor::class)]
    #[ORM\JoinColumn(nullable: true, onDelete: 'SET NULL')]
    private ?ItemColor $itemColor = null;

    #[ORM\ManyToOne(targetEntity: ItemSize::class)]
    #[ORM\JoinColumn(nullable: true, onDelete: 'SET NULL')]
    private ?ItemSize $itemSize = null;

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getItem(): ?Item
    {
        return $this->item;
    }

    public function setItem(?Item $item): self
    {
        $this->item = $item;
        if ($item) {
            $this->unitType = $item->getUnitType();
            $this->itemName = $item->getName();
        }

        return $this;
    }

    public function getItemName(): string
    {
        return $this->itemName;
    }

    public function getUnitType(): UnitType
    {
        return $this->unitType;
    }

    public function getOrder(): ?BookingOrder
    {
        return $this->order;
    }

    public function setOrder(?BookingOrder $order): self
    {
        $this->order = $order;

        return $this;
    }

    /**
     * Retorna o valor formatado para o usuário (View).
     * Ex: Se for KILOGRAM e o banco tiver 1500, retorna 1.5
     */
    public function getQuantityFormatted(): float|int
    {
        if ($this->unitType === UnitType::KILOGRAM) {
            return $this->quantity / 1000;
        }

        return $this->quantity;
    }
    
    public function getQuantity(): int { return $this->quantity; }
    public function setQuantity(int $quantity): self { $this->quantity = $quantity; return $this; }

    public function getUnitPriceCents(): int 
    { 
        return $this->unitPriceCents; 
    }

    public function setUnitPriceCents(int $unitPriceCents): self 
    { 
        $this->unitPriceCents = $unitPriceCents; 
        return $this; 
    }

    public function getSubtotalCents(): int
    {
        if ($this->unitType === UnitType::KILOGRAM) {
            return round($this->unitPriceCents * ($this->quantity / 1000));
        }

        return $this->unitPriceCents * $this->quantity;
    }

    public function getItemColor(): ?ItemColor
    {
        return $this->itemColor;
    }

    public function setItemColor(?ItemColor $itemColor): self
    {
        $this->itemColor = $itemColor;
        return $this;
    }

    public function getItemSize(): ?ItemSize
    {
        return $this->itemSize;
    }

    public function setItemSize(?ItemSize $itemSize): self
    {
        $this->itemSize = $itemSize;
        return $this;
    }

    public function getItemDescription(): ?string
    {
        $parts = [];

        if ($this->itemColor) {
            $parts[] = 'Cor: ' . $this->itemColor->getName();
        }

        if ($this->itemSize) {
            $parts[] = 'Tamanho: ' . $this->itemSize->getAbbreviation();
        }

        return $parts ? implode(', ', $parts) : null;
    }

    public function getStockReferenceId(): ?int
    {
        return $this->item?->getId();
    }
}