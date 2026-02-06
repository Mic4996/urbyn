<?php

namespace App\Bundles\Plugins\Booking\Dto;

use App\Bundles\Core\Dto\Order\OrderCheckoutConfigurationDto;

class BookingCheckoutConfigurationDto extends OrderCheckoutConfigurationDto
{
    public function __construct(
        array $enabledDeliveryTypes,
        array $enabledPaymentOnlineMethods,
        array $enabledPaymentLocalMethods,
        public readonly array $enabledPickupAddresses = [],
        public readonly array $enabledUserDeliveryAddresses = [],
        public readonly array $enabledScheduleOptions = [],
        public readonly array $dayOptions = []
    ) {
        parent::__construct(
            $enabledDeliveryTypes,
            $enabledPaymentOnlineMethods,
            $enabledPaymentLocalMethods
        );
    }
}