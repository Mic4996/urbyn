<?php

namespace App\Bundles\Core\DependencyInjection;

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
                ->arrayNode('phone_validation')
                    ->addDefaultsIfNotSet()
                    ->children()
                        ->scalarNode('api_key')
                            ->isRequired()
                            ->cannotBeEmpty()
                            ->info('Chave de API do NumVerify definida no .env')
                        ->end()
                        ->scalarNode('default_country')
                            ->defaultValue('BR')
                            ->info('Código do país padrão para validação (ISO 3166-1 alpha-2)')
                        ->end()
                    ->end()
                ->end() // phone_validation
                ->arrayNode('whatsapp_api')
                    ->addDefaultsIfNotSet()
                    ->children()
                        ->scalarNode('api_url')->defaultValue('https://graph.facebook.com/v22.0')->end()
                        ->scalarNode('token')->isRequired()->cannotBeEmpty()->end()
                        ->scalarNode('phone_number_id')->isRequired()->cannotBeEmpty()->end()
                        ->scalarNode('business_account_id')->isRequired()->cannotBeEmpty()->end()
                    ->end()
                ->end() // whatsapp_api
                ->arrayNode('user_avatar')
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
                ->end() // user_avatar
            ->end();

        return $treeBuilder;
    }
}