<?php

namespace App\Bundles\PaymentBundle\Config;

use Symfony\Component\DependencyInjection\ParameterBag\ParameterBagInterface;

class PaymentBundleGlobalConfig
{
    public function __construct(private ParameterBagInterface $params) {}

    public function getMarketplaceName(): string
    {
        return $this->params->get('payment_bundle.marketplace_name');
    }

    public function getDefaultGateway(): string
    {
        return $this->params->get('payment_bundle.default_gateway');
    }

    public function getPlatformFeePercent(): float
    {
        return (float) $this->params->get('payment_bundle.fees.platform_fee_percent');
    }

    public function getPlatformFeeFixed(): float
    {
        return (float) $this->params->get('payment_bundle.fees.platform_fee_fixed');
    }

    public function getCurrency(): string
    {
        return $this->params->get('payment_bundle.fees.currency');
    }

    // Regras de Negócio e Limites
    public function getMaxAttemptsPerOrder(): int
    {
        return $this->params->get('payment_bundle.checkout.max_attempts_per_order');
    }

    public function getSessionExpirationMinutes(): int
    {
        return $this->params->get('payment_bundle.checkout.session_expiration_minutes');
    }

    public function getMinOrderValueCents(): int
    {
        return $this->params->get('payment_bundle.checkout.min_order_value_cents');
    }
    
}
