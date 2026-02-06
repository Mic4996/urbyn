<?php

namespace App\Bundles\Core\Entity\Traits\Item;

use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

trait PriceTrait
{
    /**
     * Valor unitário armazenado em centavos.
     * Ex: 1000 representa R$ 10,00
     */
    #[ORM\Column(type: Types::INTEGER, options: ["default" => 0])]
    private int $unitAmount = 0;

    #[ORM\Column(length: 3, options: ["default" => 'BRL'])]
    private string $currency = 'BRL';

    public function getUnitAmount(): int 
    { 
        return $this->unitAmount; 
    }

    public function setUnitAmount(int $unitAmount): self 
    { 
        $this->unitAmount = $unitAmount; 
        return $this; 
    }

    public function getCurrency(): string 
    { 
        return $this->currency; 
    }

    public function setCurrency(string $currency): self 
    { 
        $this->currency = strtoupper($currency); 
        return $this; 
    }

    /**
     * Helper para obter o valor formatado para humanos (float).
     * Útil para exibição em formulários ou API.
     */
    public function getUnitAmountAsFloat(): float
    {
        return $this->unitAmount / 100;
    }
}