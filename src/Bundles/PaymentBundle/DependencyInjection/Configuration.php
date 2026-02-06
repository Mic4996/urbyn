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
                ->scalarNode('marketplace_name')
                    ->defaultValue('Urbyn')
                ->end()

                /*
                 * Gateway padrão (ex: stripe, mercadopago)
                 */
                ->scalarNode('default_gateway')
                    ->defaultValue('stripe')
                ->end()

                /*
                 * Taxas globais da plataforma
                 */
                ->arrayNode('fees')
                    ->addDefaultsIfNotSet()
                    ->children()
                        ->floatNode('platform_fee_percent')
                            ->defaultValue(1.0)
                            ->info('Porcentagem da taxa da plataforma (ex: 1.0 = 1%)')
                        ->end()
                        ->floatNode('platform_fee_fixed')
                            ->defaultValue(0.30)
                            ->info('Taxa fixa da plataforma (ex: 0.30 = R$ 0,30)')
                        ->end()
                        ->scalarNode('currency')
                            ->defaultValue('BRL')
                            ->info('Moeda padrão usada para as taxas.')
                        ->end()
                    ->end()
                ->end()

                /**
                 * Regras de Negócio e Limites
                 */
                ->arrayNode('checkout')
                    ->addDefaultsIfNotSet()
                    ->children()
                        ->integerNode('max_attempts_per_order')
                            ->defaultValue(3)
                            ->info('Número máximo de tentativas de pagamento permitidas por pedido.')
                        ->end()
                        ->integerNode('session_expiration_minutes')
                            ->defaultValue(60)
                            ->info('Duração em minutos antes que a sessão de checkout expire.')
                        ->end()
                        ->integerNode('min_order_value_cents')
                            ->defaultValue(200)
                            ->info('Valor mnimo do pedido em centavos. Pedidos com valor total abaixo deste não serão processados.')
                        ->end()
                    ->end()
                ->end()

                /*
                 * Lista de gateways configurados
                 */
                ->arrayNode('gateways')
                    ->addDefaultsIfNotSet()
                    ->children()

                        /*
                         * Stripe Gateway Configuration
                         */
                        ->arrayNode('stripe')
                            ->addDefaultsIfNotSet()
                            ->children()
                                ->booleanNode('enabled')->defaultTrue()->end()
                                ->scalarNode('secret_key')->defaultNull()->end()
                                ->scalarNode('publishable_key')->defaultNull()->end()

                                ->scalarNode('mode')
                                    ->defaultValue('sandbox')
                                    ->validate()
                                        ->ifNotInArray(['live', 'sandbox'])
                                        ->thenInvalid('Stripe mode must be "live" or "sandbox".')
                                    ->end()
                                ->end()

                                // Métodos de pagamento permitidos
                                ->arrayNode('payment_methods')
                                    ->addDefaultsIfNotSet()
                                    ->children()
                                        ->arrayNode('credit_card')
                                            ->addDefaultsIfNotSet()
                                            ->children()
                                                ->booleanNode('enabled')->defaultFalse()->end()
                                            ->end()
                                        ->end()
                                        ->arrayNode('pix')
                                            ->addDefaultsIfNotSet()
                                            ->children()
                                                ->booleanNode('enabled')->defaultFalse()->end()
                                            ->end()
                                        ->end()
                                        ->arrayNode('ticket')
                                            ->addDefaultsIfNotSet()
                                            ->children()
                                                ->booleanNode('enabled')->defaultFalse()->end()
                                            ->end()
                                        ->end()
                                    ->end()
                                ->end()

                                # Taxas do Stripe (cobradas pelo gateway)
                                ->arrayNode('gateway_fees')
                                    ->addDefaultsIfNotSet()
                                    ->children()
                                        ->arrayNode('credit_card')
                                            ->addDefaultsIfNotSet()
                                            ->children()
                                                ->floatNode('percentage')
                                                    ->defaultValue(3.99)
                                                    ->info('Porcentagem cobrada pelo Stripe (ex: 3.99 = 3,99%)')
                                                ->end()
                                                ->floatNode('fixed_fee')
                                                    ->defaultValue(0.39)
                                                    ->info('Taxa fixa cobrada pelo Stripe (ex: 0.39 = R$ 0,39)')
                                                ->end()
                                                ->floatNode('international_extra')
                                                    ->defaultValue(2.0)
                                                    ->info('Taxa adicional para cartões internacionais (em %)')
                                                ->end()
                                            ->end()
                                        ->end()
                                        ->arrayNode('pix')
                                            ->addDefaultsIfNotSet()
                                            ->children()
                                                ->floatNode('percentage')
                                                    ->defaultValue(0.0)
                                                    ->info('Porcentagem cobrada pelo Stripe para Pix (ex: 0.0 = 0%)')
                                                ->end()
                                                ->floatNode('fixed_fee')
                                                    ->defaultValue(0.0)
                                                    ->info('Taxa fixa cobrada pelo Stripe para Pix (ex: 0.0 = R$ 0,00)')
                                                ->end()
                                            ->end()
                                        ->end()

                                        ->arrayNode('ticket')
                                            ->addDefaultsIfNotSet()
                                            ->children()
                                                ->floatNode('percentage')
                                                    ->defaultValue(0.0)
                                                    ->info('Porcentagem cobrada pelo Stripe para Boleto (ex: 3.49 = 3,49%)')
                                                ->end()
                                                ->floatNode('fixed_fee')
                                                    ->defaultValue(0.0)
                                                    ->info('Taxa fixa cobrada pelo Stripe para Boleto (ex: 0.0 = R$ 0,00)')
                                                ->end()
                                            ->end()
                                        ->end()

                                    ->end()
                                ->end()

                                ->booleanNode('send_receipts')->defaultTrue()->end()
                                ->scalarNode('webhook_secret')->defaultNull()->end()

                                // Configuração do Stripe Connect
                                ->arrayNode('connect')
                                    ->addDefaultsIfNotSet()
                                    ->children()
                                        ->booleanNode('enabled')->defaultTrue()->end()
                                        ->scalarNode('pin_secret')->defaultNull()->end()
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
                                ->booleanNode('enabled')->defaultTrue()->end()

                                // Credenciais principais (da conta da plataforma)
                                ->scalarNode('client_id')->defaultNull()->end()
                                ->scalarNode('client_secret')->defaultNull()->end()
                                ->scalarNode('access_token')->defaultNull()->end()
                                ->scalarNode('access_token_test')->defaultNull()->end()

                                ->booleanNode('test_mode')->defaultTrue()->end()

                                # Métodos de pagamento permitidos
                                ->arrayNode('payment_methods')
                                    ->addDefaultsIfNotSet()
                                    ->children()
                                        ->arrayNode('credit_card')
                                            ->addDefaultsIfNotSet()
                                            ->children()
                                                ->booleanNode('enabled')->defaultFalse()->end()
                                            ->end()
                                        ->end()
                                        ->arrayNode('pix')
                                            ->addDefaultsIfNotSet()
                                            ->children()
                                                ->booleanNode('enabled')->defaultfalse()->end()
                                            ->end()
                                        ->end()
                                        ->arrayNode('ticket')
                                            ->addDefaultsIfNotSet()
                                            ->children()
                                                ->booleanNode('enabled')->defaultFalse()->end()
                                            ->end()
                                        ->end()
                                    ->end()
                                ->end()

                                ->arrayNode('gateway_fees')
                                    ->addDefaultsIfNotSet()
                                    ->children()
                                        ->arrayNode('credit_card')
                                            ->addDefaultsIfNotSet()
                                            ->children()
                                                ->floatNode('percentage')
                                                    ->defaultValue(4.99)
                                                    ->info('Porcentagem cobrada pelo Mercado Pago para Cartão de Crédito (ex: 4.99 = 4,99%)')
                                                ->end()
                                                ->floatNode('fixed_fee')
                                                    ->defaultValue(0.39)
                                                    ->info('Taxa fixa cobrada pelo Mercado Pago para Cartão de Crédito (ex: 0.39 = R$ 0,39)')
                                                ->end()
                                                ->floatNode('international_extra')
                                                    ->defaultValue(0.0)
                                                    ->info('Taxa adicional para cartões internacionais (em %)')
                                                ->end()
                                            ->end()
                                        ->end()
                                        ->arrayNode('pix')
                                            ->addDefaultsIfNotSet()
                                            ->children()
                                                ->floatNode('percentage')
                                                    ->defaultValue(0.99)
                                                    ->info('Porcentagem cobrada pelo Mercado Pago para Pix (ex: 0.99 = 0,99%)')
                                                ->end()
                                                ->floatNode('fixed_fee')
                                                    ->defaultValue(0.0)
                                                    ->info('Taxa fixa cobrada pelo Mercado Pago para Pix (ex: 0.0 = R$ 0,00)')
                                                ->end()
                                            ->end()
                                        ->end()

                                        ->arrayNode('ticket')
                                            ->addDefaultsIfNotSet()
                                            ->children()
                                                ->floatNode('percentage')
                                                    ->defaultValue(0.0)
                                                    ->info('Porcentagem cobrada pelo Mercado Pago para Boleto (ex: 3.49 = 3,49%)')
                                                ->end()
                                                ->floatNode('fixed_fee')
                                                    ->defaultValue(0.0)
                                                    ->info('Taxa fixa cobrada pelo Mercado Pago para Boleto (ex: 0.0 = R$ 0,00)')
                                                ->end()
                                            ->end()
                                        ->end()

                                    ->end()
                                ->end()

                                // Conexão OAuth (vendedores)
                                ->arrayNode('connect')
                                    ->addDefaultsIfNotSet()
                                    ->children()
                                        ->booleanNode('enabled')->defaultTrue()->end()
                                        ->scalarNode('authorization_url')
                                            ->defaultValue('https://auth.mercadopago.com/authorization')
                                        ->end()
                                        ->scalarNode('token_url')
                                            ->defaultValue('https://api.mercadopago.com/oauth/token')
                                        ->end()
                                        ->scalarNode('redirect_uri')->defaultNull()->end()
                                    ->end()
                                ->end()

                                // Webhook de retorno de eventos
                                ->scalarNode('webhook_url')->defaultNull()->end()
                            ->end()
                        ->end()

                    ->end()
                ->end()
            ->end();

        return $treeBuilder;
    }
}
