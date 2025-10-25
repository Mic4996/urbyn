<?php

namespace App\Bundles\PaymentBundle;

use Symfony\Component\DependencyInjection\ParameterBag\ParameterBagInterface;

class PaymentBundleConfig
{
    public function __construct(private ParameterBagInterface $params) {}

    // ----------------------
    // Config geral do bundle
    // ----------------------
    public function getDefaultGateway(): string
    {
        return $this->params->get('payment_bundle.default_gateway');
    }

    // ----------------------
    // Stripe
    // ----------------------
    public function getStripeSecretKey(): string
    {
        return $this->params->get('payment_bundle.gateways.stripe.secret_key');
    }

    public function getStripePublishableKey(): string
    {
        return $this->params->get('payment_bundle.gateways.stripe.publishable_key');
    }

    public function getStripeMode(): string
    {
        return $this->params->get('payment_bundle.gateways.stripe.mode');
    }

    public function getStripeWebhookSecret(): string
    {
        return $this->params->get("payment_bundle.gateways.stripe.webhook_secret");
    }

    // ----------------------
    // Métodos de pagamento e taxas
    // ----------------------
    public function getStripePaymentMethodTypes(): array
    {
        return $this->params->get('payment_bundle.gateways.stripe.payment_method_types');
    }

    public function getPlatformFeePercent(): float
    {
        return (float) $this->params->get('payment_bundle.gateways.stripe.platform_fee_percent');
    }

    public function getPlatformFeeFixed(): float
    {
        return (float) $this->params->get('payment_bundle.gateways.stripe.platform_fee_fixed');
    }

    public function getStripeFeePercentage(): float
    {
        return (float) $this->params->get('payment_bundle.gateways.stripe.fees.stripe_percentage');
    }

    public function getStripeFixedFee(): float
    {
        return (float) $this->params->get('payment_bundle.gateways.stripe.fees.stripe_fixed_fee');
    }

    public function getStripeFeePercentageInternational(): float
    {
        return (float) $this->params->get('payment_bundle.gateways.stripe.fees.stripe_percentage_international');
    }

    // ----------------------
    // Enviar recibos por e-mail automaticamente
    // ----------------------
    public function isStripeSendReceiptsEnabled(): bool
    {
        return (bool) $this->params->get('payment_bundle.gateways.stripe.send_receipts');
    }

    // ----------------------
    // Stripe Connect
    // ----------------------
    public function isStripeConnectEnabled(): bool
    {
        return (bool) $this->params->get('payment_bundle.gateways.stripe.connect.enabled');
    }

    public function getStripeConnectReturnUrl(): string
    {
        return $this->params->get('payment_bundle.gateways.stripe.connect.return_url');
    }

    public function getStripeConnectRefreshUrl(): string
    {
        return $this->params->get('payment_bundle.gateways.stripe.connect.refresh_url');
    }

    // ----------------------
    // Mercado Pago
    // ----------------------
    public function isMercadoPagoEnabled(): bool
    {
        return (bool) $this->params->get('payment_bundle.gateways.mercadopago.enabled');
    }

    public function getMercadoPagoAccessToken(): ?string
    {
        return $this->params->get('payment_bundle.gateways.mercadopago.access_token');
    }

    public function isMercadoPagoTestMode(): bool
    {
        return (bool) $this->params->get('payment_bundle.gateways.mercadopago.test_mode');
    }

    // ----------------------
    // Helpers opcionais
    // ----------------------
    public function getGatewayConfig(string $gateway, string $key): mixed
    {
        return $this->params->get("payment_bundle.gateways.$gateway.$key");
    }
}
