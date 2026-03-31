<?php

namespace App\Bundles\Plugins\Booking\DependencyInjection;

use Symfony\Component\Config\Definition\Builder\TreeBuilder;
use Symfony\Component\Config\Definition\ConfigurationInterface;

class Configuration implements ConfigurationInterface
{
    public function getConfigTreeBuilder(): TreeBuilder
    {
        $treeBuilder = new TreeBuilder('booking_plugin');
        $rootNode = $treeBuilder->getRootNode();

        $rootNode
            ->children()
                ->integerNode('item_max_colors')->defaultValue(10)->end()
                ->integerNode('item_max_sizes')->defaultValue(10)->end()
                ->integerNode('catalog_max_items')->defaultValue(15)->end()
                ->arrayNode('stock_limits')
                    ->addDefaultsIfNotSet()
                    ->children()
                        ->arrayNode('unit')
                            ->addDefaultsIfNotSet()
                            ->children()
                                ->integerNode('min')->defaultValue(1)->end()
                                ->integerNode('max')->defaultValue(10000)->end()
                            ->end()
                        ->end() // unit
                        ->arrayNode('kilogram')
                            ->addDefaultsIfNotSet()
                            ->children()
                                ->integerNode('min')->defaultValue(100)->end()
                                ->integerNode('max')->defaultValue(10000000)->end()
                            ->end()
                        ->end() // kilogram
                    ->end()
                ->end() // stock_limits
                ->integerNode('unit_amount')->defaultValue(2500)->end()

                // Configurações de upload de imagens para itens
                ->arrayNode('item_image')
                    ->children()
                        ->scalarNode('default_path')->isRequired()->end()
                        ->arrayNode('formats')
                            ->scalarPrototype()->end()
                            ->defaultValue(['image/png', 'image/jpeg'])
                        ->end()
                        ->integerNode('max_size')->defaultValue(2000000)->end()
                        ->arrayNode('proportions')
                            ->useAttributeAsKey('name')
                            ->arrayPrototype()
                                ->children()
                                    ->integerNode('width')->end()
                                    ->integerNode('height')->end()
                                    ->scalarNode('label')->end()
                                ->end()
                            ->end()
                        ->end()
                    ->end()
                ->end() // Item image

                // Configurações de upload de imagens para categorias
                ->arrayNode('category_image')
                    ->children()
                        ->scalarNode('default_path')->isRequired()->end()
                        ->arrayNode('formats')
                            ->scalarPrototype()->end()
                            ->defaultValue(['image/png', 'image/jpeg'])
                        ->end()
                        ->integerNode('max_size')->defaultValue(2000000)->end()
                        ->arrayNode('proportions')
                            ->useAttributeAsKey('name')
                            ->arrayPrototype()
                                ->children()
                                    ->integerNode('width')->end()
                                    ->integerNode('height')->end()
                                    ->scalarNode('label')->end()
                                ->end()
                            ->end()
                        ->end()
                    ->end()
                ->end() // Category image  
                
            ->end();

        return $treeBuilder;
    }
}
