<?php

namespace App\Bundles\Core\Dto\Order;

use App\Bundles\Core\Contracts\Order\LogisticConfigurationInterface;

/**
 * @deprecated
 */
class OrderLogistcUpdateConfigDto implements LogisticConfigurationInterface
{
    public function __construct(
        private readonly array $deliveryTypes = [],
        private readonly array $pickupAddresses = [],
        private readonly array $userDeliveryAddress = []
    ) {}

    public function getEnabledDeliveryTypes(): array { return $this->deliveryTypes; }
    public function getPickupAddresses(): array { return $this->pickupAddresses; }
    public function getUserDeliveryAddress(): array { return $this->userDeliveryAddress; }
}
