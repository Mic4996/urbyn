<?php

namespace App\Bundles\Core\Dto\Order;

use App\Bundles\Core\Contracts\Order\PaymentConfigurationInterface;

/**
 * @deprecated
 */
class OrderPaymentUpdateConfigDto implements PaymentConfigurationInterface
{
    public function __construct(
        private readonly array $onlineMethods = [],
        private readonly array $localMethods = []
    ) {}

    public function getEnabledPaymentOnlineMethods(): array { return $this->onlineMethods; }
    public function getEnabledPaymentLocalMethods(): array { return $this->localMethods; }
}