<?php

namespace App\Bundles\SupportBundle\DependencyInjection;

use Symfony\Component\Config\FileLocator;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Loader\YamlFileLoader;
use Symfony\Component\HttpKernel\DependencyInjection\Extension;

class SupportExtension extends Extension
{
    /**
     * Carrega a configuração e define os parâmetros.
     */
    public function load(array $configs, ContainerBuilder $container): void
    {
        // Cria uma instância da nossa classe de configuração
        $configuration = new Configuration();

        // Processa a configuração (combina os valores padrão com os da aplicação)
        $config = $this->processConfiguration($configuration, $configs);
        
        // Define o parâmetro no container de serviços, tornando-o acessível em toda a aplicação.
        // O valor virá do ficheiro de configuração da aplicação ou, se não for definido lá, do `defaultValue` da nossa Configuration.
        $container->setParameter('support_websocket_enabled', $config['websocket_enabled']);
        $container->setParameter('support_websocket_host', $config['websocket_host']);
        $container->setParameter('support_websocket_broadcast_url', $config['websocket_broadcast_url']);

        $container->setParameter('support_vapid_public_key', $config['vapid_public_key']);
        $container->setParameter('support_vapid_private_key', $config['vapid_private_key']);

        $loader = new YamlFileLoader($container, new FileLocator(__DIR__.'/../Resources/config'));
        $loader->load('services.yaml');
    }

    /**
     * Define o alias para a configuração do bundle.
     * Isto permite que a configuração na aplicação seja feita sob a chave 'support:'.
     */
    public function getAlias(): string
    {
        return 'support';
    }
}
