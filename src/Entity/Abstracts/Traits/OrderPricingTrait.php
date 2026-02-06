<?php

namespace App\Entity\Abstracts\Traits;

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

    public function getItemsCount(): int { return $this->itemsCount; }
    /**
     * Sincroniza a contagem antes de salvar no banco.
     * Esse método será chamado automaticamente pelo Doctrine.
     */
    protected function refreshItemsCount(): void { $this->itemsCount = $this->getItems()->count(); }

    public function getSubtotalCents(): int { return $this->subtotalCents; }
    public function setSubtotalCents(int $subtotal): self { $this->subtotalCents = $subtotal; return $this; }

    public function getTotalCents(): int { return $this->totalCents; }
    public function setTotalCents(int $total): self { $this->totalCents = $total; return $this; }

    public function getShippingFeeCents(): int { return $this->shippingFeeCents; }
    public function setShippingFeeCents(int $fee): self { $this->shippingFeeCents = $fee; return $this; }
}