<?php

namespace App\Bundles\OrderBundle\Entity\Interface;

interface StockableItemInterface
{
    public function getStockReferenceId(): ?int;
    public function getQuantity(): int;
}