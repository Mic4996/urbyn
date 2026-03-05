<?php

namespace App\Bundles\Core\DependencyInjection;

use Symfony\Component\Config\FileLocator;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Extension\Extension;
use Symfony\Component\DependencyInjection\Loader\YamlFileLoader;

class CoreExtension extends Extension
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

        // Validação de Telefone
        $container->setParameter('core_bundle.phone_validation.api_key', $config['phone_validation']['api_key']);
        $container->setParameter('core_bundle.phone_validation.default_country', $config['phone_validation']['default_country']);

        // Whatsapp
        $container->setParameter('core_bundle.whatsapp_api.api_url', $config['whatsapp_api']['api_url']);
        $container->setParameter('core_bundle.whatsapp_api.token', $config['whatsapp_api']['token']);
        $container->setParameter('core_bundle.whatsapp_api.phone_number_id', $config['whatsapp_api']['phone_number_id']);
        $container->setParameter('core_bundle.whatsapp_api.business_account_id', $config['whatsapp_api']['business_account_id']);

        // User Avatar
        $container->setParameter('core_bundle.user_avatar.default_path', $config['user_avatar']['default_path']);
        $container->setParameter('core_bundle.user_avatar.formats', $config['user_avatar']['formats']);
        $container->setParameter('core_bundle.user_avatar.max_size', $config['user_avatar']['max_size']);
        $container->setParameter('core_bundle.user_avatar.proportions', $config['user_avatar']['proportions']);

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
