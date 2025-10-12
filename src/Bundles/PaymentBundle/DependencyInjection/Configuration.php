<?php

namespace App\Bundles\PaymentBundle\DependencyInjection;

use Symfony\Component\Config\Definition\Builder\TreeBuilder;
use Symfony\Component\Config\Definition\ConfigurationInterface;

class Configuration implements ConfigurationInterface
{
    public function getConfigTreeBuilder(): TreeBuilder
    {
        $treeBuilder = new TreeBuilder('payment_bundle');

        $rootNode = $treeBuilder->getRootNode();
        $rootNode
            ->children()
                // Gateway padrão (stripe, mercadopago, etc.)
                ->scalarNode('default_gateway')
                    ->defaultValue('stripe')
                ->end()

                // Lista de gateways configurados
                ->arrayNode('gateways')
                    ->addDefaultsIfNotSet()
                    ->children()

                        /*
                         * Stripe Gateway Configuration
                         */
                        ->arrayNode('stripe')
                            ->addDefaultsIfNotSet()
                            ->children()
                                ->scalarNode('secret_key')->isRequired()->end()
                                ->scalarNode('publishable_key')->isRequired()->end()
                                ->scalarNode('mode')
                                    ->defaultValue('live')
                                    ->validate()
                                        ->ifNotInArray(['live', 'sandbox'])
                                        ->thenInvalid('Stripe mode must be "live" or "sandbox".')
                                    ->end()
                                ->end()

                                // Webhooks separados por contexto
                                ->scalarNode('webhook_secret_catalog')->defaultNull()->end()
                                ->scalarNode('webhook_secret_customer')->defaultNull()->end()
                                ->scalarNode('webhook_secret_subscription')->defaultNull()->end()
                                ->scalarNode('webhook_secret_payment_method')->defaultNull()->end()

                                // Configuração do Stripe Connect
                                ->arrayNode('connect')
                                    ->addDefaultsIfNotSet()
                                    ->children()
                                        ->booleanNode('enabled')->defaultFalse()->end()
                                        ->scalarNode('return_url')->defaultNull()->end()
                                        ->scalarNode('refresh_url')->defaultNull()->end()
                                    ->end()
                                ->end()
                            ->end()
                        ->end()

                        /*
                         * Mercado Pago Gateway Configuration
                         */
                        ->arrayNode('mercadopago')
                            ->addDefaultsIfNotSet()
                            ->children()
                                ->booleanNode('enabled')->defaultFalse()->end()
                                ->scalarNode('access_token')->defaultNull()->end()
                                ->booleanNode('test_mode')->defaultTrue()->end()
                            ->end()
                        ->end()

                    ->end()
                ->end()
            ->end();

        return $treeBuilder;
    }
}
