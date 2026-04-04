<?php

namespace App\Bundles\PaymentBundle\DependencyInjection;

use Symfony\Component\Config\FileLocator;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Extension\Extension;
use Symfony\Component\DependencyInjection\Loader\YamlFileLoader;

/**
 * Responsável por carregar a configuração do PaymentBundle e
 * registrar os parâmetros necessários no container do Symfony.
 */
class PaymentBundleExtension extends Extension
{
    public function getConfiguration(array $config, ContainerBuilder $container): Configuration
    {
        return new Configuration();
    }

    public function load(array $configs, ContainerBuilder $container): void
    {
        // Processa e normaliza a configuração
        $configuration = new Configuration();
        $config = $this->processConfiguration($configuration, $configs);

        /*
         * ================================
         * Configurações Globais
         * ================================
         */
        $container->setParameter('payment_bundle.marketplace_name', $config['marketplace_name']);
        $container->setParameter('payment_bundle.default_gateway', $config['default_gateway']);

        // Taxas globais da plataforma
        if (isset($config['fees'])) {
            $container->setParameter('payment_bundle.fees.platform_fee_percent', $config['fees']['platform_fee_percent']);
            $container->setParameter('payment_bundle.fees.platform_fee_fixed', $config['fees']['platform_fee_fixed']);
            $container->setParameter('payment_bundle.fees.currency', $config['fees']['currency']);
        }

        // Regras de Negócio e Limites
        if (isset($config['checkout'])) {
            $container->setParameter('payment_bundle.checkout.max_attempts_per_order', $config['checkout']['max_attempts_per_order']);
            $container->setParameter('payment_bundle.checkout.session_expiration_minutes', $config['checkout']['session_expiration_minutes']);
            $container->setParameter('payment_bundle.checkout.min_order_value_cents', $config['checkout']['min_order_value_cents']);
        }

        /*
         * ================================
         * STRIPE
         * ================================
         */
        if (isset($config['gateways']['stripe'])) {
            $stripe = $config['gateways']['stripe'];

            $container->setParameter('payment_bundle.gateways.stripe.enabled', $stripe['enabled']);
            $container->setParameter('payment_bundle.gateways.stripe.secret_key', $stripe['secret_key']);
            $container->setParameter('payment_bundle.gateways.stripe.publishable_key', $stripe['publishable_key']);

            $mode = $stripe['mode'];
            if (!in_array($mode, ['live', 'sandbox'])) {
                throw new \RuntimeException('Stripe mode must be "live" or "sandbox".');
            }
            $container->setParameter('payment_bundle.gateways.stripe.mode', $mode);

            // Métodos de pagamento (Atualizado)
            if (isset($stripe['payment_methods'])) {
                $container->setParameter('payment_bundle.gateways.stripe.payment_methods.credit_card.enabled', $stripe['payment_methods']['credit_card']['enabled']);
                $container->setParameter('payment_bundle.gateways.stripe.payment_methods.pix.enabled', $stripe['payment_methods']['pix']['enabled']);
                $container->setParameter('payment_bundle.gateways.stripe.payment_methods.ticket.enabled', $stripe['payment_methods']['ticket']['enabled']);
            }

            // Taxas específicas do Stripe
            if (isset($stripe['gateway_fees'])) {
                if (isset($stripe['gateway_fees']['credit_card'])) {
                    $container->setParameter('payment_bundle.gateways.stripe.gateway_fees.credit_card.percentage', $stripe['gateway_fees']['credit_card']['percentage']);
                    $container->setParameter('payment_bundle.gateways.stripe.gateway_fees.credit_card.fixed_fee', $stripe['gateway_fees']['credit_card']['fixed_fee']);
                    $container->setParameter('payment_bundle.gateways.stripe.gateway_fees.credit_card.international_extra', $stripe['gateway_fees']['credit_card']['international_extra']);
                }

                if (isset($stripe['gateway_fees']['pix'])) {
                    $container->setParameter('payment_bundle.gateways.stripe.gateway_fees.pix.percentage', $stripe['gateway_fees']['pix']['percentage']);
                    $container->setParameter('payment_bundle.gateways.stripe.gateway_fees.pix.fixed_fee', $stripe['gateway_fees']['pix']['fixed_fee']);
                }

                if (isset($stripe['gateway_fees']['ticket'])) {
                    $container->setParameter('payment_bundle.gateways.stripe.gateway_fees.ticket.percentage', $stripe['gateway_fees']['ticket']['percentage']);
                    $container->setParameter('payment_bundle.gateways.stripe.gateway_fees.ticket.fixed_fee', $stripe['gateway_fees']['ticket']['fixed_fee']);
                }
            }

            // Regras de Negócio e Limites (Stripe)
            if (isset($stripe['method_rules'])) {
                foreach (['credit_card', 'pix', 'ticket'] as $method) {
                    if (isset($stripe['method_rules'][$method])) {
                        $rules = $stripe['method_rules'][$method];
                        $container->setParameter("payment_bundle.gateways.stripe.method_rules.$method.min_amount", $rules['min_amount']);
                        $container->setParameter("payment_bundle.gateways.stripe.method_rules.$method.max_amount", $rules['max_amount']);
                        $container->setParameter("payment_bundle.gateways.stripe.method_rules.$method.expires_in_min", $rules['expires_in_min']);
                    }
                }
            }

            // Configurações adicionais
            $container->setParameter('payment_bundle.gateways.stripe.send_receipts', $stripe['send_receipts']);
            $container->setParameter('payment_bundle.gateways.stripe.webhook_secret', $stripe['webhook_secret']);

            // Stripe Connect
            if (isset($stripe['connect'])) {
                $container->setParameter('payment_bundle.gateways.stripe.connect.enabled', $stripe['connect']['enabled']);
                $container->setParameter('payment_bundle.gateways.stripe.connect.pin_secret', $stripe['connect']['pin_secret']);
                $container->setParameter('payment_bundle.gateways.stripe.connect.return_url', $stripe['connect']['return_url']);
                $container->setParameter('payment_bundle.gateways.stripe.connect.refresh_url', $stripe['connect']['refresh_url']);
            }
        }

        /*
         * ================================
         * MERCADO PAGO
         * ================================
         */
        if (isset($config['gateways']['mercadopago'])) {
            $mp = $config['gateways']['mercadopago'];

            $container->setParameter('payment_bundle.gateways.mercadopago.enabled', $mp['enabled']);
            $container->setParameter('payment_bundle.gateways.mercadopago.client_id', $mp['client_id']);
            $container->setParameter('payment_bundle.gateways.mercadopago.client_secret', $mp['client_secret']);
            $container->setParameter('payment_bundle.gateways.mercadopago.access_token', $mp['access_token']);
            $container->setParameter('payment_bundle.gateways.mercadopago.test_mode', $mp['test_mode']);

            // Métodos de pagamento (Adicionado)
            if (isset($mp['payment_methods'])) {
                $container->setParameter('payment_bundle.gateways.mercadopago.payment_methods', $mp['payment_methods']);
                $container->setParameter('payment_bundle.gateways.mercadopago.payment_methods.credit_card.enabled', $mp['payment_methods']['credit_card']['enabled']);
                $container->setParameter('payment_bundle.gateways.mercadopago.payment_methods.pix.enabled', $mp['payment_methods']['pix']['enabled']);
                $container->setParameter('payment_bundle.gateways.mercadopago.payment_methods.ticket.enabled', $mp['payment_methods']['ticket']['enabled']);
            }

            // Taxas específicas do Mercado Pago
            if (isset($mp['gateway_fees'])) {
                if (isset($mp['gateway_fees']['credit_card'])) {
                    $container->setParameter('payment_bundle.gateways.mercadopago.gateway_fees.credit_card.percentage', $mp['gateway_fees']['credit_card']['percentage']);
                    $container->setParameter('payment_bundle.gateways.mercadopago.gateway_fees.credit_card.fixed_fee', $mp['gateway_fees']['credit_card']['fixed_fee']);
                    $container->setParameter('payment_bundle.gateways.mercadopago.gateway_fees.credit_card.international_extra', $mp['gateway_fees']['credit_card']['international_extra']);
                }

                if (isset($mp['gateway_fees']['pix'])) {
                    $container->setParameter('payment_bundle.gateways.mercadopago.gateway_fees.pix.percentage', $mp['gateway_fees']['pix']['percentage']);
                    $container->setParameter('payment_bundle.gateways.mercadopago.gateway_fees.pix.fixed_fee', $mp['gateway_fees']['pix']['fixed_fee']);
                }

                if (isset($mp['gateway_fees']['ticket'])) {
                    $container->setParameter('payment_bundle.gateways.mercadopago.gateway_fees.ticket.percentage', $mp['gateway_fees']['ticket']['percentage']);
                    $container->setParameter('payment_bundle.gateways.mercadopago.gateway_fees.ticket.fixed_fee', $mp['gateway_fees']['ticket']['fixed_fee']);
                }
            }

            // Regras de Negócio e Limites (Mercado Pago)
            if (isset($mp['method_rules'])) {
                foreach (['credit_card', 'pix', 'ticket'] as $method) {
                    if (isset($mp['method_rules'][$method])) {
                        $rules = $mp['method_rules'][$method];
                        $container->setParameter("payment_bundle.gateways.mercadopago.method_rules.$method.min_amount", $rules['min_amount']);
                        $container->setParameter("payment_bundle.gateways.mercadopago.method_rules.$method.max_amount", $rules['max_amount']);
                        $container->setParameter("payment_bundle.gateways.mercadopago.method_rules.$method.expires_in_min", $rules['expires_in_min']);
                    }
                }
            }

            // Configurações de conexão (OAuth)
            if (isset($mp['connect'])) {
                $container->setParameter('payment_bundle.gateways.mercadopago.connect.enabled', $mp['connect']['enabled']);
                $container->setParameter('payment_bundle.gateways.mercadopago.connect.authorization_url', $mp['connect']['authorization_url']);
                $container->setParameter('payment_bundle.gateways.mercadopago.connect.token_url', $mp['connect']['token_url']);
                $container->setParameter('payment_bundle.gateways.mercadopago.connect.redirect_uri', $mp['connect']['redirect_uri']);
            }

            // Webhook
            $container->setParameter('payment_bundle.gateways.mercadopago.webhook_url', $mp['webhook_url']);
            $container->setParameter('payment_bundle.gateways.mercadopago.webhook_secret', $mp['webhook_secret']);
        }

        /*
         * ================================
         * Carrega serviços do bundle
         * ================================
         */
        $loader = new YamlFileLoader($container, new FileLocator(__DIR__.'/../Resources/config'));
        $loader->load('services.yaml');
    }

    public function getAlias(): string
    {
        return 'payment_bundle';
    }
}
