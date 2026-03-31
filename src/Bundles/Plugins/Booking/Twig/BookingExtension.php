<?php

namespace App\Bundles\Plugins\Booking\Twig;

use App\Bundles\Plugins\Booking\BookingConfig;
use App\Bundles\Plugins\Booking\Config\CategoryMediaConfig;
use App\Bundles\Plugins\Booking\Config\ItemImageConfig;
use App\Bundles\Plugins\Booking\Provider\BookingProvider;
use App\Bundles\Plugins\Booking\Entity\Item;
use App\Bundles\Plugins\Booking\Entity\Booking;
use App\Bundles\Plugins\Booking\Entity\Category;
use Symfony\Component\Asset\Packages;
use Twig\Extension\AbstractExtension;
use Twig\TwigFunction;

class BookingExtension extends AbstractExtension
{
    public function __construct(
        private readonly BookingProvider $bookingProvider,
        private readonly Packages $assetPackages,
        private readonly ItemImageConfig $itemImageConfig,
        private readonly CategoryMediaConfig $categoryMediaConfig,
    ) {}

    public function getFunctions(): array
    {
        return [
            // Função para acessar o booking de qualquer lugar no Twig
            new TwigFunction('current_booking', [$this, 'getCurrentBooking']),
            new TwigFunction('current_booking_config', [$this, 'getCurrentBookingConfig']),
            new TwigFunction('booking_item_image_path', [$this, 'getBookingItemImage']),
            new TwigFunction('booking_category_icon', [$this, 'getCategoryIcon']),
            new TwigFunction('booking_category_banner', [$this, 'getCategoryBanner']),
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

    public function getCategoryIcon(?Category $category): string
    {
        // Fallback do YAML
        $default = $this->categoryMediaConfig->getDefaultPath(); 
        
        if (!$category || !$category->getDisplayIcon()) {
            return $this->assetPackages->getUrl($default);
        }

        return $this->resolvePath($category->getDisplayIcon());
    }

    public function getCategoryBanner(?Category $category): string
    {
        // Fallback do YAML
        $default = 'images/placeholder-banner-slim.png'; 
        
        if (!$category || !$category->getDisplayBanner()) {
            return $this->assetPackages->getUrl($default);
        }

        return $this->resolvePath($category->getDisplayBanner());
    }

    /**
     * Auxiliar para verificar se é URL externa ou caminho de asset
     */
    private function resolvePath(?string $path): string
    {
        if (empty($path)) {
            return '';
        }

        if (filter_var($path, FILTER_VALIDATE_URL)) {
            return $path;
        }

        return $this->assetPackages->getUrl($path);
    }

    public function getBookingItemImage(?Item $item): string
    {
        $default = $this->itemImageConfig->getDefaultPath();
        if (!$item || empty($item->getDisplayImage())) {
            return $this->assetPackages->getUrl($default);
        }

        return $this->resolvePath($item->getDisplayImage());
    }
}