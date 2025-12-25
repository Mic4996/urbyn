<?php

namespace App\Bundles\CoreBundle\DependencyInjection;

use Symfony\Component\Config\Definition\Builder\TreeBuilder;
use Symfony\Component\Config\Definition\ConfigurationInterface;

class Configuration implements ConfigurationInterface
{
    public function getConfigTreeBuilder(): TreeBuilder
    {
        $treeBuilder = new TreeBuilder('core_bundle');
        $rootNode = $treeBuilder->getRootNode();

        $rootNode
            ->children()
                ->arrayNode('notifications')
                    ->addDefaultsIfNotSet()
                    ->children()
                        ->integerNode('max_per_page')
                            ->defaultValue(10)
                            ->info('Máximo de notificações exibidas no dropdown.')
                        ->end()
                        ->booleanNode('delete_after_read')
                            ->defaultFalse()
                            ->info('Se as notificações devem ser removidas após lidas.')
                        ->end()
                    ->end()
                ->end() // notificações
            ->end();

        return $treeBuilder;
    }
}