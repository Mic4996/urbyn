<?php

namespace App\Bundles\PaymentBundle\Contract;

use App\Bundles\PaymentBundle\Enum\Gateway;

interface GatewayConfigInterface
{
    public function isEnabled(): bool;

    public function getGateway(): Gateway;

    /**
     * Retorna o nome legível do gateway (ex: "Stripe", "Mercado Pago").
     */
    public function getDisplayName(): string;

    public function getMode(): string;

    public function getCreditCardPercentageFee(): float;
    public function getCreditCardFixedFee(): float;
    public function getCreditCardInternationalExtra(): float;

    public function getPixPercentageFee(): float;
    public function getPixFixedFee(): float;

    public function isCreditCardEnabled(): bool;
    public function isPixEnabled(): bool;
    public function isTicketEnabled(): bool;

    public function getPlatformFeePercent(): float;

    public function getPlatformFeeFixed(): float;

    public function getWebhookUrl(): ?string;
}
