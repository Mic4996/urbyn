<?php

namespace App\Bundles\Plugins\Booking\DependencyInjection;

use Symfony\Component\Config\FileLocator;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Extension\Extension;
use Symfony\Component\DependencyInjection\Loader\YamlFileLoader;

class BookingExtension extends Extension
{
    public function getConfiguration(array $config, ContainerBuilder $container): Configuration
    {
        return new Configuration();
    }

    public function load(array $configs, ContainerBuilder $container): void
    {
        // Processa e normaliza a configuração
        $configuration = new Configuration();
        $config = $this->processConfiguration($configuration, $configs);
        
        // Transforma as chaves do array em parâmetros do container
        // Ex: %booking_plugin.item_max_colors%
        foreach ($config as $key => $value) {
            $container->setParameter('booking_plugin.' . $key, $value);
        }

        $loader = new YamlFileLoader($container, new FileLocator(__DIR__.'/../Resources/config'));
        $loader->load('services.yaml');
    }

    public function getAlias(): string
    {
        return 'booking_plugin';
    }
}
