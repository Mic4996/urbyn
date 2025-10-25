<?php

namespace App\Contracts;

use Doctrine\Common\Collections\Collection;
use App\Bundles\PaymentBundle\Contract\PayableItemInterface;

interface HasOrderItemsInterface
{
    /**
     * @return Collection<int, PayableItemInterface>
     */
    public function getItems(): Collection;

    /**
     * Retorna a soma total dos subtotais dos itens.
     */
    public function getItemsSubtotal(): float;

    /**
     * Retorna a contagem de itens.
     */
    public function getItemsCount(): int;
}
