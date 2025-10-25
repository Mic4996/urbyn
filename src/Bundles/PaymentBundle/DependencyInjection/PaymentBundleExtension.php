<?php

namespace App\Bundles\PaymentBundle\DependencyInjection;

use Symfony\Component\Config\FileLocator;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Loader\YamlFileLoader;
use Symfony\Component\DependencyInjection\Extension\Extension;
use Symfony\Component\DependencyInjection\Reference;
use Symfony\Component\DependencyInjection\Loader\PhpFileLoader;
use Symfony\Component\Config\Definition\Processor;
use App\Bundles\PaymentBundle\DependencyInjection\Configuration;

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
        // Processa e normaliza a configuração vinda do YAML
        $configuration = new Configuration();
        $config = $this->processConfiguration($configuration, $configs);

        // Define parâmetros globais
        $container->setParameter('payment_bundle.default_gateway', $config['default_gateway']);

        // ---- Stripe ----
        if (isset($config['gateways']['stripe'])) {
            $stripe = $config['gateways']['stripe'];

            $container->setParameter('payment_bundle.gateways.stripe.secret_key', $stripe['secret_key']);
            $container->setParameter('payment_bundle.gateways.stripe.publishable_key', $stripe['publishable_key']);

            $mode = $stripe['mode'];
            if (!in_array($mode, ['live','sandbox'])) {
                throw new \RuntimeException('Stripe mode must be "live" or "sandbox".');
            }
            $container->setParameter('payment_bundle.gateways.stripe.mode', $mode);

            // Métodos de pagamento e taxas
            $container->setParameter('payment_bundle.gateways.stripe.payment_method_types', $stripe['payment_method_types']);
            $container->setParameter('payment_bundle.gateways.stripe.platform_fee_percent', $stripe['fees']['platform_fee_percent']);
            $container->setParameter('payment_bundle.gateways.stripe.platform_fee_fixed', $stripe['fees']['platform_fee_fixed']);
            $container->setParameter('payment_bundle.gateways.stripe.fees.stripe_percentage', $stripe['fees']['stripe_percentage']);
            $container->setParameter('payment_bundle.gateways.stripe.fees.stripe_fixed_fee', $stripe['fees']['stripe_fixed_fee']);
            $container->setParameter('payment_bundle.gateways.stripe.fees.stripe_percentage_international', $stripe['fees']['stripe_percentage_international']);
            
            // Eviar recibos por e-mail automaticamente
            $container->setParameter('payment_bundle.gateways.stripe.send_receipts', $stripe['send_receipts']);

            // Webhooks específicos
            $container->setParameter('payment_bundle.gateways.stripe.webhook_secret', $stripe['webhook_secret']);
            //$container->setParameter('payment_bundle.gateways.stripe.webhook_secret_customer', $stripe['webhook_secret_customer']);
            //$container->setParameter('payment_bundle.gateways.stripe.webhook_secret_subscription', $stripe['webhook_secret_subscription']);
           // $container->setParameter('payment_bundle.gateways.stripe.webhook_secret_payment_method', $stripe['webhook_secret_payment_method']);

            // Stripe Connect
            $container->setParameter('payment_bundle.gateways.stripe.connect.enabled', $stripe['connect']['enabled']);
            $container->setParameter('payment_bundle.gateways.stripe.connect.return_url', $stripe['connect']['return_url']);
            $container->setParameter('payment_bundle.gateways.stripe.connect.refresh_url', $stripe['connect']['refresh_url']);

        }

        // ---- Mercado Pago ----
        if (isset($config['gateways']['mercadopago'])) {
            $mp = $config['gateways']['mercadopago'];

            $container->setParameter('payment_bundle.gateways.mercadopago.enabled', $mp['enabled']);
            $container->setParameter('payment_bundle.gateways.mercadopago.access_token', $mp['access_token']);
            $container->setParameter('payment_bundle.gateways.mercadopago.test_mode', $mp['test_mode']);
        }

        // Carrega os serviços definidos no bundle
        $loader = new YamlFileLoader($container, new FileLocator(__DIR__.'/../Resources/config'));
        $loader->load('services.yaml');
    }

    public function getAlias(): string
    {
        // Mantém o prefixo usado no YAML (payment_bundle)
        return 'payment_bundle';
    }
}
