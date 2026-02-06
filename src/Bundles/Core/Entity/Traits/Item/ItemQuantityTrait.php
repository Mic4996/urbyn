<?php

namespace App\Bundles\Core\Entity\Traits\Item;

use App\Enum\UnitType;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

trait ItemQuantityTrait {

    #[ORM\Column(type: Types::INTEGER, options: ["default" => 0])]
    private int $quantityAvailable = 0;

    #[ORM\Column(type: Types::INTEGER, options: ["default" => 0])]
    private int $minQuantity = 0;

    #[ORM\Column(type: Types::INTEGER, options: ["default" => 0])]
    private int $maxQuantity = 0;

    #[ORM\Column(enumType: UnitType::class)]
    private ?UnitType $unitType = null;

    public function getQuantityAvailable(): int { return $this->quantityAvailable; }
    public function setQuantityAvailable(int $quantity): self { $this->quantityAvailable = $quantity; return $this; }

    /**
     * Retorna o valor formatado para o usuário (View/Human).
     * Ex: Se for KILOGRAM e o banco tiver 1500, retorna 1.5
     */
    public function getQuantityAvailableFormatted(): float|int 
    {
        if ($this->unitType === UnitType::KILOGRAM) {
            return $this->quantityAvailable / 1000;
        }

        return $this->quantityAvailable;
    }

    public function getMinQuantity(): int { return $this->minQuantity; }
    public function setMinQuantity(int $minQuantity): self { $this->minQuantity = $minQuantity; return $this; }

    /**
     * Retorna o valor formatado para o usuário (View/Human).
     * Ex: Se for KILOGRAM e o banco tiver 1500, retorna 1.5
     */
    public function getMinQuantityFormatted(): float|int
    {
        if ($this->unitType === UnitType::KILOGRAM) {
            return $this->minQuantity / 1000;
        }

        return $this->minQuantity;
    }
    
    public function getMaxQuantity(): int { return $this->maxQuantity; }
    public function setMaxQuantity(int $maxQuantity): self { $this->maxQuantity = $maxQuantity; return $this; }

    /**
     * Retorna o valor formatado para o usuário (View/Human).
     * Ex: Se for KILOGRAM e o banco tiver 1500, retorna 1.5
     */
    public function getMaxQuantityFormatted(): float|int
    {
        if ($this->unitType === UnitType::KILOGRAM) {
            return $this->maxQuantity / 1000;
        }

        return $this->maxQuantity;
    }
    
    /**
     * Método auxiliar para saber se o item permite frações.
     * Útil para o JS decidir qual máscara aplicar.
     */
    public function isFractionable(): bool
    {
        return $this->unitType === UnitType::KILOGRAM;
    }

    public function getUnitType(): ?UnitType
    {
        return $this->unitType;
    }

    public function setUnitType(UnitType $unitType): static
    {
        $this->unitType = $unitType;

        return $this;
    }

    /**
     * Define o limite máximo real que o usuário pode selecionar.
     * É o menor valor entre o estoque disponível e o máximo permitido por compra.
     */
    public function getEffectiveMaxQuantity(): int
    {
        return min($this->quantityAvailable, $this->maxQuantity);
    }

    /**
     * Retorna se o item está em estado crítico de estoque.
     */
    public function isLowStock(): bool
    {
        return $this->quantityAvailable <= $this->minQuantity;
    }
}