<?php

namespace App\Bundles\Plugins\Booking\Twig;

use App\Bundles\Plugins\Booking\Booking as BookingPlugin;
use App\Bundles\Plugins\Booking\BookingConfig;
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
        private readonly BookingPlugin $bookingPlugin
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
        $dataConfig = $this->bookingPlugin->getDataConfig(
            BookingPlugin::DATA_TYPE_IMAGE
        );
        
        $defaultImagePath = $dataConfig['default_path'] ?? null;

        if($defaultImagePath === null) {
            throw new \RuntimeException('Imagem padrão para itens reserváveis não está configurada.');
        }

        if (!$item) {
            return $this->assetPackages->getUrl($defaultImagePath);
        }

        $displayPath = $item->getDisplayImage();
        if (empty($displayPath)) {
            return $this->assetPackages->getUrl($defaultImagePath);
        }
        
        if (filter_var($displayPath, FILTER_VALIDATE_URL)) {
            return $displayPath;
        }

        return $this->assetPackages->getUrl($displayPath);
      }
}