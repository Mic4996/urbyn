<?php

namespace App\Bundles\Plugins\Booking\DependencyInjection;

use Symfony\Component\Config\FileLocator;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Extension\Extension;
use Symfony\Component\DependencyInjection\Loader\YamlFileLoader;

class BookingExtension extends Extension
{
    public function load(array $configs, ContainerBuilder $container): void
    {
        $configuration = new Configuration();
        $config = $this->processConfiguration($configuration, $configs);

        $container->setParameter('booking_plugin.unit_amount', $config['unit_amount']);

        $container->setParameter('booking_plugin.item_max_colors', $config['item_max_colors']);
        $container->setParameter('booking_plugin.item_max_sizes', $config['item_max_sizes']);
        $container->setParameter('booking_plugin.catalog_max_items', $config['catalog_max_items']);

        $container->setParameter('booking_plugin.stock_limits', $config['stock_limits']);
        $container->setParameter('booking_plugin.stock_limits.unit.min', $config['stock_limits']['unit']['min']);
        $container->setParameter('booking_plugin.stock_limits.unit.max', $config['stock_limits']['unit']['max']);
        $container->setParameter('booking_plugin.stock_limits.kilogram.min', $config['stock_limits']['kilogram']['min']);
        $container->setParameter('booking_plugin.stock_limits.kilogram.max', $config['stock_limits']['kilogram']['max']);
        
        $container->setParameter('booking_plugin.item_image.default_path', $config['item_image']['default_path']);
        $container->setParameter('booking_plugin.item_image.formats', $config['item_image']['formats']);
        $container->setParameter('booking_plugin.item_image.max_size', $config['item_image']['max_size']);
        $container->setParameter('booking_plugin.item_image.proportions', $config['item_image']['proportions']);

        $container->setParameter('booking_plugin.category_image.default_path', $config['category_image']['default_path']);
        $container->setParameter('booking_plugin.category_image.formats', $config['category_image']['formats']);
        $container->setParameter('booking_plugin.category_image.max_size', $config['category_image']['max_size']);
        $container->setParameter('booking_plugin.category_image.proportions', $config['category_image']['proportions']);
        
        // Carrega os serviços do bundle
        $loader = new YamlFileLoader($container, new FileLocator(__DIR__.'/../Resources/config'));
        $loader->load('services.yaml');
    }

    public function getAlias(): string
    {
        return 'booking_plugin';
    }
}