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
                ->integerNode('image_max_size')->defaultValue(2097152)->end()
                ->arrayNode('image_allowed_formats')
                    ->scalarPrototype()->end()
                    ->defaultValue(['image/png', 'image/jpeg'])
                ->end()
                ->integerNode('image_thumb_width')->defaultValue(300)->end()
                ->integerNode('image_thumb_height')->defaultValue(300)->end()
            ->end();

        return $treeBuilder;
    }
}
