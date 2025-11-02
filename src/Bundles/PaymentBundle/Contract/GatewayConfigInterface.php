<?php

namespace App\Bundles\PaymentBundle\Contract;

interface GatewayConfigInterface
{
    public function isEnabled(): bool;

    /**
     * Retorna o identificador técnico do gateway (ex: "stripe", "mercadopago").
     */
    public function getGatewayName(): string;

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

    public function getPlatformFeePercent(): float;

    public function getPlatformFeeFixed(): float;

    public function getWebhookUrl(): ?string;
}
