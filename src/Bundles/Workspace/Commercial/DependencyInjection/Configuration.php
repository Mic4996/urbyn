<?php

namespace App\Bundles\Workspace\Commercial\DependencyInjection;

use Symfony\Component\Config\Definition\Builder\TreeBuilder;
use Symfony\Component\Config\Definition\ConfigurationInterface;

class Configuration implements ConfigurationInterface
{
    public function getConfigTreeBuilder(): TreeBuilder
    {
        $treeBuilder = new TreeBuilder('commercial_bundle');
        $rootNode = $treeBuilder->getRootNode();

        $rootNode
            ->children()
                ->arrayNode('profile')
                    ->children()
                        ->arrayNode('absence')
                            ->children()
                                ->scalarNode('default_message')
                                    ->defaultValue('Informamos que o atendimento deste perfil está temporariamente suspenso. No momento, as informações estão disponíveis apenas para consulta. Agradecemos a compreensão e retornaremos em breve.')
                                ->end()
                                ->booleanNode('show_contact_on_absence')
                                    ->defaultTrue()
                                ->end()
                            ->end()
                        ->end() // absence
                        ->arrayNode('logo')
                            ->children()
                                ->scalarNode('default_path')->isRequired()->end()
                                ->arrayNode('formats')
                                    ->scalarPrototype()->end()
                                    ->defaultValue(['image/png', 'image/jpeg'])
                                ->end()
                                ->integerNode('max_size')->defaultValue(1000000)->end()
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
                        ->end() // logo
                        ->arrayNode('cover')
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
                        ->end() // cover
                    ->end()
                ->end() // profile
            ->end();

        return $treeBuilder;
    }
}