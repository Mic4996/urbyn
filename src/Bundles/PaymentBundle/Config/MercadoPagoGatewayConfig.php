<?php

namespace App\Bundles\PaymentBundle\Config;

use App\Bundles\PaymentBundle\Contract\GatewayConfigInterface;
use App\Bundles\PaymentBundle\Enum\Gateway;
use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;
use Symfony\Component\DependencyInjection\ParameterBag\ParameterBagInterface;

#[AutoconfigureTag('app.gateway_config')]
class MercadoPagoGatewayConfig implements GatewayConfigInterface
{
    public function __construct(
        private ParameterBagInterface $params,
        private PaymentBundleGlobalConfig $global
    ) {}

    public function getGateway(): Gateway
    {
        return Gateway::MERCADOPAGO;
    }

    public function getDisplayName(): string
    {
        return Gateway::MERCADOPAGO->getLabel();
    }

    public function isEnabled(): bool
    {
        return (bool) $this->params->get('payment_bundle.gateways.mercadopago.enabled');
    }

    public function getMode(): string
    {
        return $this->isTestMode() ? 'sandbox' : 'live';
    }

    public function getClientId(): ?string
    {
        return $this->params->get('payment_bundle.gateways.mercadopago.client_id');
    }

    public function getClientSecret(): ?string
    {
        return $this->params->get('payment_bundle.gateways.mercadopago.client_secret');
    }

    public function getAccessToken(): ?string
    {
        return $this->params->get('payment_bundle.gateways.mercadopago.access_token');
    }

    public function isTestMode(): bool
    {
        return (bool) $this->params->get('payment_bundle.gateways.mercadopago.test_mode');
    }

    // --- Métodos de Pagamento ---

    public function getPaymentMethods(): array
    {
        return (array) $this->params->get('payment_bundle.gateways.mercadopago.payment_methods');
    }

    public function isTicketEnabled(): bool
    {
        return (bool) $this->params->get('payment_bundle.gateways.mercadopago.payment_methods.ticket.enabled');
    }
    
    public function isCreditCardEnabled(): bool
    {
        return (bool) $this->params->get('payment_bundle.gateways.mercadopago.payment_methods.credit_card.enabled');
    }

    public function isPixEnabled(): bool
    {
        return (bool) $this->params->get('payment_bundle.gateways.mercadopago.payment_methods.pix.enabled');
    }

    // --- Taxas Específicas (Card) ---

    public function getCreditCardPercentageFee(): float
    {
        return (float) $this->params->get('payment_bundle.gateways.mercadopago.gateway_fees.credit_card.percentage');
    }

    public function getCreditCardFixedFee(): int
    {
        return (int) $this->params->get('payment_bundle.gateways.mercadopago.gateway_fees.credit_card.fixed_fee');
    }

    public function getCreditCardInternationalExtra(): float
    {
        return (float) $this->params->get('payment_bundle.gateways.mercadopago.gateway_fees.credit_card.international_extra');
    }

    // --- Taxas Específicas (Pix) ---

    public function getPixPercentageFee(): float
    {
        return (float) $this->params->get('payment_bundle.gateways.mercadopago.gateway_fees.pix.percentage');
    }

    public function getPixFixedFee(): int
    {
        return (int) $this->params->get('payment_bundle.gateways.mercadopago.gateway_fees.pix.fixed_fee');
    }

    // --- Taxas de (Boleto) ---
    public function getTicketPercentageFee(): float
    {
        return (float) $this->params->get('payment_bundle.gateways.mercadopago.gateway_fees.ticket.percentage');
    }

    public function getTicketFixedFee(): int
    {
        return (int) $this->params->get('payment_bundle.gateways.mercadopago.gateway_fees.ticket.fixed_fee');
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

    // --- Webhook ---

    public function getWebhookUrl(): ?string
    {
        return $this->params->get('payment_bundle.gateways.mercadopago.webhook_url');
    }

    // --- OAuth connect ---

    public function isConnectEnabled(): bool
    {
        return (bool) $this->params->get('payment_bundle.gateways.mercadopago.connect.enabled');
    }

    public function getAuthorizationUrl(): ?string
    {
        return $this->params->get('payment_bundle.gateways.mercadopago.connect.authorization_url');
    }

    public function getTokenUrl(): ?string
    {
        return $this->params->get('payment_bundle.gateways.mercadopago.connect.token_url');
    }

    public function getRedirectUri(): ?string
    {
        return $this->params->get('payment_bundle.gateways.mercadopago.connect.redirect_uri');
    }

    // --- Regras de Métodos (Limites e Expiração) ---

    public function getCreditCardMinAmount(): int
    {
        return (int) $this->params->get('payment_bundle.gateways.mercadopago.method_rules.credit_card.min_amount');
    }

    public function getCreditCardMaxAmount(): int
    {
        return (int) $this->params->get('payment_bundle.gateways.mercadopago.method_rules.credit_card.max_amount');
    }

    public function getPixMinAmount(): int
    {
        return (int) $this->params->get('payment_bundle.gateways.mercadopago.method_rules.pix.min_amount');
    }

    public function getPixMaxAmount(): int
    {
        return (int) $this->params->get('payment_bundle.gateways.mercadopago.method_rules.pix.max_amount');
    }

    public function getPixExpiresInMinutes(): int
    {
        return (int) $this->params->get('payment_bundle.gateways.mercadopago.method_rules.pix.expires_in_min');
    }

    public function getTicketMinAmount(): int
    {
        return (int) $this->params->get('payment_bundle.gateways.mercadopago.method_rules.ticket.min_amount');
    }

    public function getTicketMaxAmount(): int
    {
        return (int) $this->params->get('payment_bundle.gateways.mercadopago.method_rules.ticket.max_amount');
    }

    public function getTicketExpiresInMinutes(): int
    {
        return (int) $this->params->get('payment_bundle.gateways.mercadopago.method_rules.ticket.expires_in_min');
    }

    public function getWebhookSecret(): ?string
    {
        return $this->params->get('payment_bundle.gateways.mercadopago.webhook_secret');
    }
}
