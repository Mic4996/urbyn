<?php

namespace App\Bundles\Core\Contracts\Order;

/**
 * @deprecated
 */
interface LogisticConfigurationInterface {
    public function getEnabledDeliveryTypes(): array;
    public function getPickupAddresses(): array;
    public function getUserDeliveryAddress(): array;
}