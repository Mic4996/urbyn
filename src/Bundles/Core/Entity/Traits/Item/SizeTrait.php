<?php

namespace App\Bundles\Core\Entity\Traits\Item;

use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

trait SizeTrait {

    #[ORM\Column(type: Types::STRING, length: 5)]
    private string $abbreviation;

    #[ORM\Column(type: Types::STRING, length: 20, nullable: true)]
    private ?string $name = null;
    
    /**
     * Ex: +5000 (R$ 50,00 a mais por ser um tamanho maior)
     */
    #[ORM\Column(type: Types::INTEGER, options: ['default' => 0])]
    private int $priceModifierCents = 0;

    public function getName(): ?string { return $this->name; }
    public function getAbbreviation(): string { return $this->abbreviation; }
    public function setName(?string $name): self {
         $this->name = ucfirst(strtolower($name)); 
         return $this; 
    }
    public function setAbbreviation(string $abbreviation): self { 
        $this->abbreviation = strtoupper($abbreviation); 
        return $this; 
    }

    public function getPriceModifierCents(): int { return $this->priceModifierCents; }
    public function setPriceModifierCents(int $priceModifierCents): self { 
        $this->priceModifierCents = $priceModifierCents; 
        return $this; 
    }
}