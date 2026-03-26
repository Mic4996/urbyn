<?php

namespace App\Bundles\PaymentBundle\Config;

use App\Bundles\PaymentBundle\Contract\GatewayConfigInterface;
use App\Bundles\PaymentBundle\Enum\Gateway;
use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;
use Symfony\Component\DependencyInjection\ParameterBag\ParameterBagInterface;

#[AutoconfigureTag('app.gateway_config')]
class StripeGatewayConfig implements GatewayConfigInterface
{
    public function __construct(
        private ParameterBagInterface $params,
        private PaymentBundleGlobalConfig $global
    ) {}

    public function getGateway(): Gateway
    {
        return Gateway::STRIPE;
    }

    public function getDisplayName(): string
    {
        return Gateway::STRIPE->getLabel();
    }

    public function isEnabled(): bool
    {
        return (bool) $this->params->get('payment_bundle.gateways.stripe.enabled');
    }

    public function getMode(): string
    {
        return $this->params->get('payment_bundle.gateways.stripe.mode');
    }

    public function getSecretKey(): string
    {
        return $this->params->get('payment_bundle.gateways.stripe.secret_key');
    }

    public function getPublishableKey(): string
    {
        return $this->params->get('payment_bundle.gateways.stripe.publishable_key');
    }

    // --- Métodos de Pagamento ---

    public function isCreditCardEnabled(): bool
    {
        return (bool) $this->params->get('payment_bundle.gateways.stripe.payment_methods.credit_card.enabled');
    }

    public function isPixEnabled(): bool
    {
        return (bool) $this->params->get('payment_bundle.gateways.stripe.payment_methods.pix.enabled');
    }

    public function isTicketEnabled(): bool
    {
        return (bool) $this->params->get('payment_bundle.gateways.stripe.payment_methods.ticket.enabled');
    }

    // --- Taxas Específicas (Card) ---

    public function getCreditCardPercentageFee(): float
    {
        return (float) $this->params->get('payment_bundle.gateways.stripe.gateway_fees.credit_card.percentage');
    }

    public function getCreditCardFixedFee(): int
    {
        return (float) $this->params->get('payment_bundle.gateways.stripe.gateway_fees.credit_card.fixed_fee');
    }

    public function getCreditCardInternationalExtra(): float
    {
        return (float) $this->params->get('payment_bundle.gateways.stripe.gateway_fees.credit_card.international_extra');
    }

    // --- Taxas Específicas (Pix) ---

    public function getPixPercentageFee(): float
    {
        return (float) $this->params->get('payment_bundle.gateways.stripe.gateway_fees.pix.percentage');
    }

    public function getPixFixedFee(): int
    {
        return (int) $this->params->get('payment_bundle.gateways.stripe.gateway_fees.pix.fixed_fee');
    }

    // --- Taxas de (Boleto) ---
    public function getTicketPercentageFee(): float
    {
        return (float) $this->params->get('payment_bundle.gateways.stripe.gateway_fees.ticket.percentage');
    }

    public function getTicketFixedFee(): int
    {
        return (int) $this->params->get('payment_bundle.gateways.stripe.gateway_fees.ticket.fixed_fee');
    }

    // --- Taxas da Plataforma (Globais) ---

    public function getPlatformFeePercent(): float
    {
        return $this->global->getPlatformFeePercent();
    }

    public function getPlatformFeeFixed(): int
    {
        return $this->global->getPlatformFeeFixed();
    }

    /**
     * Retorna a URL de webhook (se configurada).
     * Nota: O Stripe geralmente não define uma URL de webhook na config,
     * apenas o 'webhook_secret' para verificação.
     */
    public function getWebhookUrl(): ?string
    {
        // O Stripe não tem um 'webhook_url' na config, apenas o 'webhook_secret'
        return null;
    }

    public function getWebhookSecret(): ?string
    {
        return $this->params->get('payment_bundle.gateways.stripe.webhook_secret');
    }

    // --- Stripe Connect ---

    public function isConnectEnabled(): bool
    {
        return (bool) $this->params->get('payment_bundle.gateways.stripe.connect.enabled');
    }

    public function getConnectPinSecret(): string
    {
        return $this->params->get('payment_bundle.gateways.stripe.connect.pin_secret');
    }

    public function getConnectReturnUrl(): ?string
    {
        return $this->params->get('payment_bundle.gateways.stripe.connect.return_url');
    }

    public function getConnectRefreshUrl(): ?string
    {
        return $this->params->get('payment_bundle.gateways.stripe.connect.refresh_url');
    }

    // --- Configurações adicionais ---

    public function isSendReceiptsEnabled(): bool
    {
        return (bool) $this->params->get('payment_bundle.gateways.stripe.send_receipts');
    }


// --- Regras de Métodos (Limites e Expiração) ---

    public function getCreditCardMinAmount(): int
    {
        return (int) $this->params->get('payment_bundle.gateways.stripe.method_rules.credit_card.min_amount');
    }

    public function getCreditCardMaxAmount(): int
    {
        return (int) $this->params->get('payment_bundle.gateways.stripe.method_rules.credit_card.max_amount');
    }

    public function getPixMinAmount(): int
    {
        return (int) $this->params->get('payment_bundle.gateways.stripe.method_rules.pix.min_amount');
    }

    public function getPixMaxAmount(): int
    {
        return (int) $this->params->get('payment_bundle.gateways.stripe.method_rules.pix.max_amount');
    }

    public function getPixExpiresInMinutes(): int
    {
        return (int) $this->params->get('payment_bundle.gateways.stripe.method_rules.pix.expires_in_min');
    }

    public function getTicketMinAmount(): int
    {
        return (int) $this->params->get('payment_bundle.gateways.stripe.method_rules.ticket.min_amount');
    }

    public function getTicketMaxAmount(): int
    {
        return (int) $this->params->get('payment_bundle.gateways.stripe.method_rules.ticket.max_amount');
    }

    public function getTicketExpiresInMinutes(): int
    {
        return (int) $this->params->get('payment_bundle.gateways.stripe.method_rules.ticket.expires_in_min');
    }
}
