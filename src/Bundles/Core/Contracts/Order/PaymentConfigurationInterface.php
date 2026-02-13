<?php

namespace App\Bundles\Core\Contracts\Order;

interface PaymentConfigurationInterface {
    public function getEnabledPaymentOnlineMethods(): array;
    public function getEnabledPaymentLocalMethods(): array;
}