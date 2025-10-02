<?php

namespace App\Bundles\PluginsBundle\Entity\Booking;

use App\Bundles\PluginsBundle\Enum\Booking\UnitType;
use App\Bundles\PluginsBundle\Repository\Booking\OrderRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: OrderRepository::class)]
#[ORM\Table(name: 'plugins_booking__order_items')]
class OrderItem
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne(targetEntity: BookableItem::class)]
    #[ORM\JoinColumn(nullable: false)]
    private ?BookableItem $bookableItem = null;

    #[ORM\ManyToOne(targetEntity: Order::class, inversedBy: 'items')]
    #[ORM\JoinColumn(nullable: false)]
    private ?Order $order = null;

    #[ORM\Column(type: Types::DECIMAL, precision: 8, scale: 3, name: 'quantity', options: ["default" => '0.000'])]
    private string $quantity = '0.000';

    #[ORM\Column(type: Types::DECIMAL, name: 'unit_price', precision: 8, scale: 2, options: ["default" => '0.00'])]
    private string $unitPrice = '0.00';

    #[ORM\ManyToOne(targetEntity: BookableItemColor::class)]
    #[ORM\JoinColumn(nullable: true)]
    private ?BookableItemColor $bookableItemColor = null;

    #[ORM\ManyToOne(targetEntity: BookableItemSize::class)]
    #[ORM\JoinColumn(nullable: true)]
    private ?BookableItemSize $bookableItemSize = null;

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getBookableItem(): ?BookableItem
    {
        return $this->bookableItem;
    }

    public function setBookableItem(?BookableItem $bookableItem): self
    {
        $this->bookableItem = $bookableItem;

        return $this;
    }

    public function getOrder(): ?Order
    {
        return $this->order;
    }

    public function setOrder(?Order $order): self
    {
        $this->order = $order;

        return $this;
    }

    public function getQuantity(): float
    {
        /* if($this->bookableItem?->getUnitType() === UnitType::UNIT){
            return (float)$this->quantity;
        } */
        
        return (float)$this->quantity;
    }

    public function setQuantity(float $quantity): self
    {
        $this->quantity = (string)$quantity;
        return $this;
    }

    public function getUnitPrice(): float
    {
        return (float)$this->unitPrice;
    }

    public function setUnitPrice(string $unitPrice): static
    {
        $this->unitPrice = $unitPrice;

        return $this;
    }

    /**
     * Método de Conveniência para calcular o subtotal do item (preço * quantidade).
     *
     * @return float O subtotal do item, arredondado para 2 casas decimais.
     */
    public function getSubtotal(): float
    {
        // Garantir que os valores sejam numéricos e converter para float para a operação
        $unitPrice = (float) $this->unitPrice;
        $quantity = (float) $this->quantity;

        // Multiplicação
        $totalFloat = $unitPrice * $quantity;
        
        // CORREÇÃO CRUCIAL: Arredonda o resultado para 2 casas decimais para precisão monetária
        return round($totalFloat, 2); 
    }

    public function getBookableItemColor(): ?BookableItemColor
    {
        return $this->bookableItemColor;
    }

    public function setBookableItemColor(?BookableItemColor $bookableItemColor): self
    {
        $this->bookableItemColor = $bookableItemColor;

        return $this;
    }

    public function getBookableItemSize(): ?BookableItemSize
    {
        return $this->bookableItemSize;
    }

    public function setBookableItemSize(?BookableItemSize $bookableItemSize): self
    {
        $this->bookableItemSize = $bookableItemSize;

        return $this;
    }
}