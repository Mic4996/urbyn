<?php

namespace App\Bundles\Plugins\Booking\Dto;

use App\Bundles\Core\Service\Platform\QuantityProcessor;
use App\Bundles\Plugins\Booking\Entity\ShoppingListItem;

class ShoppingListItemDto
{
    public ?string $quantity = null; // Valor para o ElSelect
    public ?string $customQuantity = null; // Valor formatado para o TextType
    public $color = null;
    public $size = null;
    public bool $isCustom = false;

    public static function fromEntity(ShoppingListItem $listItem, QuantityProcessor $processor): self
    {
        $dto = new self();
        $dto->color = $listItem->getItemColor();
        $dto->size = $listItem->getItemSize();
        $dto->isCustom = $listItem->isCustomQuantity(); // Campo novo no DTO

        $unitType = $listItem->getItem()->getUnitType();
        $formattedValue = $processor->formatFromInteger($listItem->getQuantity(), $unitType);
        $unitLabel = $unitType->isKilogram() ? ' kg' : ' un';

        if ($listItem->isCustomQuantity()) {
            $dto->quantity = 'custom';
            $dto->customQuantity = $formattedValue . $unitLabel;
        } else {
            $dto->quantity = $formattedValue . $unitLabel;
            $dto->customQuantity = null;
        }

        return $dto;
    }
}