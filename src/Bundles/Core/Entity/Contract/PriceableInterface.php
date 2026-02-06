<?php

namespace App\Bundles\Core\Entity\Contract;

interface PriceableInterface
{
    /**
     * Retorna o preço base em centavos.
     */
    public function getBasePriceCents(): int;
}