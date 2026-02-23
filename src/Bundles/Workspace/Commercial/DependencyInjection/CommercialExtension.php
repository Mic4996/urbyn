<?php

namespace App\Bundles\Workspace\Commercial\DependencyInjection;

use Symfony\Component\Config\FileLocator;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Extension\Extension;
use Symfony\Component\DependencyInjection\Loader\YamlFileLoader;

final class CommercialExtension extends Extension
{
    public function load(array $configs, ContainerBuilder $container): void
    {
        $configuration = new Configuration();
        $config = $this->processConfiguration($configuration, $configs);

        // Definir Parameters para fácil acesso via $container->getParameter()
        // ou via injeção no twig (ex: commercial_bundle.profile.absence.default_message)
        $container->setParameter('commercial_bundle.profile.absence.default_message', $config['profile']['absence']['default_message']);
        $container->setParameter('commercial_bundle.profile.absence.show_contact_on_absence', $config['profile']['absence']['show_contact_on_absence']);
        
        // LogoConfig 
        $container->setParameter('commercial_bundle.logo.default_path', $config['profile']['logo']['default_path']);
        $container->setParameter('commercial_bundle.logo.formats', $config['profile']['logo']['formats']);
        $container->setParameter('commercial_bundle.logo.max_size', $config['profile']['logo']['max_size']);
        $container->setParameter('commercial_bundle.logo.proportions', $config['profile']['logo']['proportions']);

        // CoverConfig
        $container->setParameter('commercial_bundle.cover.default_path', $config['profile']['cover']['default_path']);
        $container->setParameter('commercial_bundle.cover.formats', $config['profile']['cover']['formats']);
        $container->setParameter('commercial_bundle.cover.max_size', $config['profile']['cover']['max_size']);
        $container->setParameter('commercial_bundle.cover.proportions', $config['profile']['cover']['proportions']);
        
        // Carrega os serviços do bundle
        $loader = new YamlFileLoader($container, new FileLocator(__DIR__.'/../Resources/config'));
        $loader->load('services.yaml');
    }

    public function getAlias(): string
    {
        return 'commercial_bundle';
    }
}