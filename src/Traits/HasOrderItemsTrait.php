<?php

namespace App\Traits;

use Doctrine\Common\Collections\Collection;
use Doctrine\Common\Collections\ArrayCollection;
use App\Bundles\PaymentBundle\Contract\PayableItemInterface;

trait HasOrderItemsTrait
{
    /** @var Collection<int, PayableItemInterface> */
    protected Collection $items;

    public function initializeItems(): void
    {
        if (!isset($this->items)) {
            $this->items = new ArrayCollection();
        }
    }

    public function getItems(): Collection
    {
        $this->initializeItems();
        return $this->items;
    }

    public function getItemsSubtotal(): float
    {
        return array_sum(array_map(
            fn (PayableItemInterface $item) => $item->getSubtotal(),
            $this->items->toArray()
        ));
    }

    public function getItemsCount(): int
    {
        return $this->items->count();
    }
}
