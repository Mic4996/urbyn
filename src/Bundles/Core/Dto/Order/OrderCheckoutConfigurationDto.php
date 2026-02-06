<?php

namespace App\Bundles\Core\Dto\Order;

class OrderCheckoutConfigurationDto
{
    public function __construct(
        public readonly array $enabledDeliveryTypes = [],
        public readonly array $enabledPaymentOnlineMethods = [],
        public readonly array $enabledPaymentLocalMethods = [],
    ) {}
}