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

    /**
     * Retorna o array completo para o data-limit do JS
     */
    public function getStockLimits(): array
    {
        return $this->get('stock_limits');
    }

    public function getItemMaxQuantityUnit(): int
    {
        return (int) $this->get('stock_limits.unit.max');
    }

    public function getItemMinQuantityUnit(): int
    {
        return (int) $this->get('stock_limits.unit.min');
    }

    public function getItemMaxQuantityKilogram(): int
    {
        return (int) $this->get('stock_limits.kilogram.max');
    }

    public function getItemMinQuantityKilogram(): int
    {
        return (int) $this->get('stock_limits.kilogram.min');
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