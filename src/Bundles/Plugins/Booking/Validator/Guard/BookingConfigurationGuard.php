<?php

namespace App\Bundles\Plugins\Booking\Validator\Guard;

use App\Bundles\Plugins\Booking\Contract\BookingConfigurationValidatorInterface;
use App\Bundles\Plugins\Booking\Entity\Booking;
use Symfony\Component\DependencyInjection\Attribute\AutowireIterator;

class BookingConfigurationGuard
{
    /** @param iterable<BookingConfigurationValidatorInterface> $validators */
    public function __construct(
        #[AutowireIterator(tag: 'app.booking_configuration_validator')]
        private iterable $validators
    ) {}

    public function validateSettings(Booking $booking, array $changeSet): void
    {
        foreach ($this->validators as $validator) {
            $validator->validate($booking, $changeSet);
        }
    }
}