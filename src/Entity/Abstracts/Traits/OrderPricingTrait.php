<?php

namespace App\Entity\Abstracts\Traits;

use App\Bundles\Core\Entity\Order\OrderAdjustment;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

trait OrderPricingTrait
{
    #[ORM\Column(type: Types::INTEGER, options: ['default' => 0])]
    protected int $shippingFeeCents = 0;

    #[ORM\Column(type: Types::INTEGER, options: ['default' => 0])]
    protected int $subtotalCents = 0;

    #[ORM\Column(type: Types::INTEGER, options: ['default' => 0])]
    protected int $totalCents = 0;

    #[ORM\Column(type: Types::INTEGER, options: ['default' => 0])]
    protected int $itemsCount = 0;

    #[ORM\OneToMany(
        mappedBy: 'order',
        targetEntity: OrderAdjustment::class, 
        cascade: ['persist', 'remove'], 
        orphanRemoval: true
    )]
    #[ORM\OrderBy(['id' => 'ASC'])]
    protected Collection $adjustments;

    protected function initializeOrderAdjustments(): void
    {
        $this->adjustments = new ArrayCollection();
    }

    public function getItemsCount(): int { return $this->itemsCount; }
    /**
     * Sincroniza a contagem antes de salvar no banco.
     * Esse método será chamado automaticamente pelo Doctrine.
     */
    protected function refreshItemsCount(): void { $this->itemsCount = $this->getItems()->count(); }

    public function getSubtotalCents(): int { return $this->subtotalCents; }
    public function setSubtotalCents(int $subtotal): self { $this->subtotalCents = $subtotal; return $this; }

    /**
     * @return int valor em centavos da soma total de items + custos.
     */
    public function getTotalCents(): int { return $this->totalCents; }
    
    /**
     * @param int $total valor em centavos da soma total de items + custos.
     */
    public function setTotalCents(int $total): self { $this->totalCents = $total; return $this; }

    public function getShippingFeeCents(): int { return $this->shippingFeeCents; }
    public function setShippingFeeCents(int $fee): self { $this->shippingFeeCents = $fee; return $this; }

    /**
     * @return Collection<int, OrderAdjustment>
     */
    public function getAdjustments(): Collection
    {
        return $this->adjustments;
    }

    public function addAdjustment(OrderAdjustment $adjustment): self
    {
        if (!$this->adjustments->contains($adjustment)) {
            $this->adjustments->add($adjustment);
            $adjustment->setOrder($this);
        }

        return $this;
    }

    /**
     * Retorna a soma de todos os ajustes (positivos e negativos)
     */
    public function getAdjustmentsTotalCents(): int
    {
        $total = 0;
        foreach ($this->adjustments as $adjustment) {
            $total += $adjustment->getCalculatedAmount();
        }
        return $total;
    }

    /**
     * Retorna o valor total real, somando subtotal, frete e todos os ajustes manuais.
     * Útil para garantir que o valor em memória está sincronizado com os ajustes recém-adicionados.
     */
    public function getTotalWithAdjustments(): int
    {
        $base = $this->subtotalCents + $this->shippingFeeCents;
        $adjustments = $this->getAdjustmentsTotalCents();

        // O total nunca deve ser inferior a zero
        return max(0, $base + $adjustments);
    }

    /**
     * Sincroniza a coluna totalCents com o cálculo atual dos ajustes.
     * Deve ser chamado antes de persistir a Order após um novo ajuste.
     */
/*     public function refreshTotalCents(): self
    {
        $this->totalCents = $this->getTotalWithAdjustments();
        
        return $this;
    } */
}