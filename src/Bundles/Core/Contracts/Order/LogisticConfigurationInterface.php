<?php

namespace App\Bundles\Core\Contracts\Order;

interface LogisticConfigurationInterface {
    public function getEnabledDeliveryTypes(): array;
    public function getPickupAddresses(): array;
    public function getUserDeliveryAddress(): array;
}