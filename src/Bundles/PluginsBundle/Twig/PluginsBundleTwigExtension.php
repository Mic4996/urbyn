<?php

namespace App\Bundles\PluginsBundle\Twig;

use Symfony\Component\DependencyInjection\ParameterBag\ParameterBagInterface;
use Twig\Extension\AbstractExtension;
use Twig\Extension\GlobalsInterface;

class PluginsBundleTwigExtension extends AbstractExtension implements GlobalsInterface
{
    public function __construct(
        private readonly ParameterBagInterface $parameterBag
    ) {}

    public function getGlobals(): array
    {
        return [
            'plugins_bundle_config' => [
                'booking' => [
                    'item' => [
                        'max_colors' => $this->parameterBag->get('plugins_bundle.booking.item.max_colors'),
                        'max_sizes' => $this->parameterBag->get('plugins_bundle.booking.item.max_sizes'),
                        'catalog_max_items' => $this->parameterBag->get('plugins_bundle.booking.catalog.max_items'),
                    ],
                ],
            ],
        ];
    }
}