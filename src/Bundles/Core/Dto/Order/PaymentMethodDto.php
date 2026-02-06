<?php

namespace App\Bundles\Core\Dto\Order;

class PaymentMethodDto
{
    public function __construct(
        public string $id, // 'pix', 'credit_card', 'ticket'
        public string $label,
        public string $icon,
    ) {}
}