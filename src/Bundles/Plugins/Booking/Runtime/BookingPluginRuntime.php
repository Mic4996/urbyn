<?php

namespace App\Bundles\Plugins\Booking\Runtime;

use App\Bundles\Plugins\Booking\Booking;
use App\Bundles\Plugins\Booking\Entity\BookableItem;
use Symfony\Component\Asset\Packages;
use Twig\Extension\RuntimeExtensionInterface;

class BookingPluginRuntime implements RuntimeExtensionInterface {

    public function __construct(
        private readonly Packages $assetPackages,
        private readonly Booking $bookingPlugin
    ){}

    public function getBookingItemImage(BookableItem $item): string
    {
        $dataConfig = $this->bookingPlugin->getDataConfig(
            Booking::DATA_TYPE_IMAGE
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