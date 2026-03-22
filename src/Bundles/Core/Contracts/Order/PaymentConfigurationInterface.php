<?php

namespace App\Bundles\Core\Contracts\Order;

/**
 * @deprecated
 */
interface PaymentConfigurationInterface {
    public function getEnabledPaymentOnlineMethods(): array;
    public function getEnabledPaymentLocalMethods(): array;
}