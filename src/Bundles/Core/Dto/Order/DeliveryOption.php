<?php

namespace App\Bundles\Core\Dto\Order;

use App\Bundles\Core\Enum\Order\DeliveryType;

class DeliveryOption
{
    public function __construct(
        private readonly DeliveryType $type,
        private readonly int $feeCents,
        private readonly string $label,
        private readonly string $description = '',
        private readonly string $icon = 'truck'
    ) {}

    public function getType(): DeliveryType { return $this->type; }
    public function getFeeCents(): int { return $this->feeCents; }
    public function getLabel(): string { return $this->label; }
    public function getDescription(): string { return $this->description; }
    public function getIcon(): string { return $this->icon; }

    public function getFeeAsFloat(): float 
    {
        return $this->feeCents / 100;
    }
    
    public function isFree(): bool
    {
        return $this->feeCents === 0;
    }
}