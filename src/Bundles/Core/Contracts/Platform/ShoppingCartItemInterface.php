<?php

namespace App\Bundles\Core\Contracts\Platform;

interface ShoppingCartItemInterface
{
    public function isPickup(): bool;
    public function isDelivery(): bool;
}