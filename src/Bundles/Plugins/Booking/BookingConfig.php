<?php
namespace App\Bundles\Plugins\Booking;

use Symfony\Component\DependencyInjection\ParameterBag\ParameterBagInterface;

class BookingConfig
{
    public function __construct(
        private readonly ParameterBagInterface $params
    ) {}

    /**
     * Acesso genérico para parâmetros do plugin.
     */
    public function get(string $key): mixed
    {
        return $this->params->get('booking_plugin.' . $key);
    }

    // --- Quotas e Limites ---

    public function getItemMaxColors(): int
    {
        return (int) $this->get('item_max_colors');
    }

    public function getItemMaxSizes(): int
    {
        return (int) $this->get('item_max_sizes');
    }

    public function getCatalogMaxItems(): int
    {
        return (int) $this->get('catalog_max_items');
    }

    // --- Configurações Comerciais ---

    public function getUnitAmount(): int
    {
        return (int) $this->get('unit_amount');
    }

    // --- Configurações de Mídia (Upload) ---

    public function getImageMaxSize(): int
    {
        return (int) $this->get('image_max_size');
    }

    public function getImageAllowedFormats(): array
    {
        return (array) $this->get('image_allowed_formats');
    }

    public function getImageThumbWidth(): int
    {
        return (int) $this->get('image_thumb_width');
    }

    public function getImageThumbHeight(): int
    {
        return (int) $this->get('image_thumb_height');
    }
}