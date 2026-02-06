<?php

namespace App\Bundles\Plugins\Booking\Service;

use App\Bundles\Core\Service\Platform\QuantityProcessor;
use App\Bundles\Plugins\Booking\Entity\Item;

class BookingQuantityHelper
{
    public function __construct(private readonly QuantityProcessor $quantityProcessor) {}

    public function generateQuantityChoices(Item $item, int $maxOptions = 6): array
    {
        $isKilogram = $item->getUnitType()->isKilogram();
        $maxQuantity = $item->getEffectiveMaxQuantity();
        $minQuantity = $item->getMinQuantity();

        $choices = [];
        $currentQuantity = $minQuantity;

        for ($i = 0; $i < $maxOptions; $i++) {
            if ($currentQuantity <= $maxQuantity) {
                $unitLabel = $isKilogram ? ' kg' : ($currentQuantity > 1 ? ' unidades' : ' unidade');
                $unitValue = $isKilogram ? ' kg' : ' un'; // Compatibilidade com o JS

                $formatted = $this->quantityProcessor->formatFromInteger($currentQuantity, $item->getUnitType());
                
                $label = $formatted . $unitLabel;
                $value = $formatted . $unitValue;

                $choices[$label] = $value;
                $currentQuantity += $minQuantity;
            }
        }

        // Adiciona a opção "Customizada"
        if ($maxQuantity > ($currentQuantity - $minQuantity)) {
            $lastFormatted = $this->quantityProcessor->formatFromInteger($currentQuantity - $minQuantity, $item->getUnitType());
            $label = sprintf('Mais de %s%s...', $lastFormatted, $isKilogram ? ' kg' : ' unidades');
            $choices[$label] = 'custom';
        }

        return $choices;
    }
}