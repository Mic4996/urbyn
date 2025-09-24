<?php

namespace App\Bundles\PluginsBundle\DependencyInjection;

use Symfony\Component\Config\FileLocator;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Loader\YamlFileLoader;
use Symfony\Component\HttpKernel\DependencyInjection\Extension;

class PluginsBundleExtension extends Extension
{
    public function load(array $configs, ContainerBuilder $container): void
    {
        $configuration = new Configuration();

        // O resultado de processConfiguration já é um array plano com as chaves completas
        $config = $this->processConfiguration($configuration, $configs);
        $bookingConfig = $config['booking'];
        // Acessa e define os parâmetros diretamente, usando as chaves completas
        $container->setParameter('plugins_bundle.booking.item.max_colors', $bookingConfig['item_max_colors']);
        $container->setParameter('plugins_bundle.booking.item.max_sizes', $bookingConfig['item_max_sizes']);
        $container->setParameter('plugins_bundle.booking.catalog.max_items', $bookingConfig['catalog_max_items']);
        
        $loader = new YamlFileLoader($container, new FileLocator(__DIR__.'/../Resources/config'));
        $loader->load('services.yaml');
    }

    public function getAlias(): string
    {
        return 'plugins_bundle';
    }
}