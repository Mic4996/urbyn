<?php

namespace App\Bundles\Core\Dto\Order;

use App\Bundles\Core\Enum\Payment\PaymentFlow;
use App\Bundles\Core\Enum\Payment\PaymentMethod;

class PaymentOption
{
    public function __construct(
        private readonly PaymentMethod $method,
        private readonly PaymentFlow $flow,
        private readonly string $label,
        private readonly string $description,
        private readonly string $icon = 'lucide:credit-card',
    ) {}

    public function getMethod(): PaymentMethod { return $this->method; }
    public function getFlow(): PaymentFlow { return $this->flow; }
    public function getLabel(): string { return $this->label; }
    public function getDescription(): string { return $this->description; }
    public function getIcon(): string { return $this->icon; }
}