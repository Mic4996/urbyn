<?php

namespace App\Bundles\PluginsBundle\DependencyInjection;

use Symfony\Component\Config\Definition\Builder\TreeBuilder;
use Symfony\Component\Config\Definition\ConfigurationInterface;

class Configuration implements ConfigurationInterface
{
    public function getConfigTreeBuilder(): TreeBuilder
    {
        $treeBuilder = new TreeBuilder('plugins_bundle');
    
        $treeBuilder->getRootNode()
            ->children()
                ->arrayNode('booking')
                    ->addDefaultsIfNotSet()
                        ->children()
                            ->integerNode('item_max_colors')
                                ->info('O número máximo de cores que um item pode ter.')
                                ->defaultValue(10)
                            ->end()
                            ->integerNode('item_max_sizes')
                                ->info('O número máximo de tamanhos que um item pode ter.')
                                ->defaultValue(10)
                            ->end()
                            ->integerNode('catalog_max_items')
                                ->info('O número máximo de itens que podem ser adicionados a um catálogo.')
                                ->defaultValue(15)
                            ->end()
                        ->end()
                ->end()

            ->end()
        ;

        return $treeBuilder;
    }
}