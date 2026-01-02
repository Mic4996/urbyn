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
                ->integerNode('item_max_colors')
                    ->defaultValue(10)
                    ->min(1)
                ->end()
                ->integerNode('item_max_sizes')
                    ->defaultValue(10)
                    ->min(1)
                ->end()
                ->integerNode('catalog_max_items')
                    ->defaultValue(15)
                    ->min(1)
                ->end()
            ->end();

        return $treeBuilder;
    }
}
