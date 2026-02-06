<?php

namespace App\Bundles\Core\Entity\Traits\Item;

use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

trait ColorTrait {

    #[ORM\Column(type: Types::STRING, length: 50)]
    private string $name;

    #[ORM\Column(type: Types::STRING, length: 7, nullable: true)]
    private ?string $hex = null;

    /**
     * Valor que será somado ao preço base do item. 
     * Ex: +1000 (R$ 10,00 a mais por esta cor)
     */
    #[ORM\Column(type: Types::INTEGER, options: ['default' => 0])]
    private int $priceModifierCents = 0;

    public function getName(): string { return $this->name; }
    public function setName(string $name): self {
         $this->name = ucfirst(strtolower($name)); 
         return $this; 
    }
    public function getHex(): ?string { return $this->hex; }
    public function setHex(?string $hex): self { $this->hex = $hex; return $this; }
    public function getPriceModifierCents(): int { return $this->priceModifierCents; }
    public function setPriceModifierCents(int $priceModifierCents): self { 
        $this->priceModifierCents = $priceModifierCents; 
        return $this; 
    }
}