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

                                // Métodos de pagamento e taxas
                                ->arrayNode('payment_method_types')
                                    ->prototype('scalar')->end()
                                    ->defaultValue(['card'])
                                ->end()
                                ->arrayNode('fees')
                                    ->addDefaultsIfNotSet()
                                    ->children()
                                        // Taxas da plataforma
                                        ->floatNode('platform_fee_percent')
                                            ->defaultValue(0.0)
                                            ->info('Percentage of the transaction amount for platform fee (e.g., 0.02 for 2%)')
                                        ->end()
                                        ->floatNode('platform_fee_fixed')
                                            ->defaultValue(0)
                                            ->info('Fixed platform fee in cents (e.g., 30 for $0.30)')
                                        ->end()
                                        // Taxas Stripe 
                                        ->floatNode('stripe_percentage')
                                            ->defaultValue(0.0)
                                            ->info('Percentage of the transaction amount for Stripe fee (e.g., 0.02 for 2%)')
                                        ->end()
                                        ->floatNode('stripe_fixed_fee')
                                            ->defaultValue(0)
                                            ->info('Fixed fee in cents (e.g., 30 for $0.30)')
                                        ->end()
                                        ->floatNode('stripe_percentage_international')
                                            ->defaultValue(0.0)
                                            ->info('Additional percentage for international cards (e.g., 0.02 for 2%)')
                                        ->end()
                                    ->end()
                                ->end()

                                // Enviar recibos por e-mail automaticamente
                                ->booleanNode('send_receipts')->defaultFalse()->end()
                                
                                // Webhooks
                                ->scalarNode('webhook_secret')->defaultNull()->end()
                                //->scalarNode('webhook_secret_customer')->defaultNull()->end()
                                //->scalarNode('webhook_secret_subscription')->defaultNull()->end()
                                //->scalarNode('webhook_secret_payment_method')->defaultNull()->end()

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
