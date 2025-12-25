<?php

namespace App\Bundles\CoreBundle\DependencyInjection;

use Symfony\Component\Config\FileLocator;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Extension\Extension;
use Symfony\Component\DependencyInjection\Loader\YamlFileLoader;

class CoreBundleExtension extends Extension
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

        /*
         * ================================
         * Define parâmetros de configuração
         * ================================
         */
        $container->setParameter('core_bundle.notifications.max_per_page', $config['notifications']['max_per_page']);
        $container->setParameter('core_bundle.notifications.delete_after_read', $config['notifications']['delete_after_read']);

        /*
         * ================================
         * Carrega serviços do bundle
         * ================================
         */
        $loader = new YamlFileLoader($container, new FileLocator(__DIR__.'/../Resources/config'));
        $loader->load('services.yaml');
    }

    public function getAlias(): string
    {
        return 'core_bundle';
    }
}
