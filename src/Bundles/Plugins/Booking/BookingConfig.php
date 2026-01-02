<?php

namespace App\Bundles\Plugins\Booking;

use Symfony\Component\DependencyInjection\ParameterBag\ParameterBagInterface;

class BookingConfig
{
    public function __construct(
        private readonly ParameterBagInterface $params
    ) {}

    public function get(string $key): mixed
    {
        // Retorna o parâmetro definido na Extension (ex: booking_plugin.item_max_colors)
        return $this->params->get('booking_plugin.' . $key);
    }

    public function getItemMaxColors(): int
    {
        return (int) $this->params->get('booking_plugin.item_max_colors');
    }

    public function getItemMaxSizes(): int
    {
        return (int) $this->params->get('booking_plugin.item_max_sizes');
    }

    public function getCatalogMaxItems(): int
    {
        return (int) $this->params->get('booking_plugin.catalog_max_items');
    }
}