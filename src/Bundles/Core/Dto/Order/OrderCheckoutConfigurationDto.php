<?php

namespace App\Bundles\Core\Dto\Order;

class OrderCheckoutConfigurationDto
{
    public function __construct(
        public readonly array $deliveryTypes = [],
        public readonly array $paymentOptions = [],
    ) {}
}