<?php

namespace App\Bundles\Plugins\Booking\Provider;

use App\Bundles\Plugins\Booking\Entity\Booking;
use App\Bundles\Plugins\Booking\Repository\BookingRepository;
use App\Bundles\Core\Entity\Workspace\WorkspaceProfile;
use App\Bundles\Core\Provider\Platform\AbstractPluginProvider;
use App\Bundles\Plugins\Booking\Entity\Catalog;
use App\Bundles\Plugins\Booking\Booking as BookingPlugin;

/**
 * @extends AbstractPluginProvider<Booking>
 */
class BookingClientProvider extends AbstractPluginProvider
{

    public function __construct(
        private readonly BookingRepository $bookingRepository,
        private readonly BookingPlugin $bookingPlugin
    ) {}

    protected function getPluginDisplayName(): string 
    {
        return $this->bookingPlugin->getLabel();
    }

    public function getSettings(WorkspaceProfile $profile): Booking
    {
        return $this->getFromCache($profile, function() use ($profile) {
            $booking = $this->bookingRepository->findOneBy(['workspace' => $profile]);
            return $this->guard($profile, $booking);
        });
    }

    public function getBooking(WorkspaceProfile $profile): Booking 
    {
        return $this->getSettings($profile);
    }

    public function getCatalog(WorkspaceProfile $profile): ?Catalog
    {
        return $this->getBooking($profile)->getCatalog();
    }

    public function isAvailable(WorkspaceProfile $profile): bool
    {
        try {
            return $this->getBooking($profile)->isActive();
        } catch (\Exception $e) {
            return false;
        }
    }
}