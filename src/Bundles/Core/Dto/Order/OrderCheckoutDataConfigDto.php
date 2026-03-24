<?php

namespace App\Bundles\Core\Dto\Order;

use App\Bundles\Core\Dto\Order\DeliveryOption;
use App\Bundles\Core\Dto\Order\PaymentOption;
use App\Bundles\Core\Dto\Order\ScheduleOption;
use App\Bundles\Core\Dto\Order\DayOption;
use App\Bundles\Core\Entity\Workspace\Address;
use App\Entity\UserAddress;

class OrderCheckoutDataConfigDto
{
    /**
     * @param array<DeliveryOption> $deliveryTypes
     * @param array<PaymentOption> $paymentOptions
     * @param array<Address> $pickupAddresses
     * @param array<UserAddress> $userAddresses
     * @param array<ScheduleOption> $scheduleOptions
     * @param array<DayOption> $scheduleDays
     * @param bool $canTransactOnline
     */
    public function __construct(
        public readonly array $deliveryTypes = [],
        public readonly array $paymentOptions = [],
        public readonly array $pickupAddresses = [],
        public readonly array $userAddresses = [],
        public readonly array $scheduleOptions = [],
        public readonly array $scheduleDays = [],
        public readonly bool $canTransactOnline = false
    ) {}
}