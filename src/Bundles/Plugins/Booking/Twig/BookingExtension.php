<?php

namespace App\Bundles\Plugins\Booking\Twig;

use App\Bundles\Plugins\Booking\BookingConfig;
use App\Bundles\Plugins\Booking\Config\ItemImageConfig;
use App\Bundles\Plugins\Booking\Provider\BookingProvider;
use App\Bundles\Plugins\Booking\Entity\Item;
use App\Bundles\Plugins\Booking\Entity\Booking;
use Symfony\Component\Asset\Packages;
use Twig\Extension\AbstractExtension;
use Twig\TwigFunction;

class BookingExtension extends AbstractExtension
{
    public function __construct(
        private readonly BookingProvider $bookingProvider,
        private readonly Packages $assetPackages,
        private readonly ItemImageConfig $itemImageConfig
    ) {}

    public function getFunctions(): array
    {
        return [
            // Função para acessar o booking de qualquer lugar no Twig
            new TwigFunction('current_booking', [$this, 'getCurrentBooking']),
            new TwigFunction('current_booking_config', [$this, 'getCurrentBookingConfig']),
            new TwigFunction('booking_item_image_path', [$this, 'getBookingItemImage']),
        ];
    }

    public function getCurrentBooking(): ?Booking
    {
        try {
            return $this->bookingProvider->getBooking();
        } catch (\Exception $e) {
            return null;
        }
    }

    public function getCurrentBookingConfig(): BookingConfig
    {
        return $this->bookingProvider->getBookingConfig();
    }

    public function getBookingItemImage(Item $item): string
    {
        $default = $this->itemImageConfig->getDefaultPath();
        if (!$item) {
            return $this->assetPackages->getUrl($default);
        }

        $displayPath = $item->getDisplayImage();
        if (empty($displayPath)) {
            return $this->assetPackages->getUrl($default);
        }
        
        if (filter_var($displayPath, FILTER_VALIDATE_URL)) {
            return $displayPath;
        }

        return $this->assetPackages->getUrl($displayPath);
      }
}