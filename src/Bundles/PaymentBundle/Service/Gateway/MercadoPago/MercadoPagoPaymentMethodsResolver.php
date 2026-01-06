<?php

namespace App\Bundles\PaymentBundle\Service\Gateway\MercadoPago;

use App\Bundles\PaymentBundle\Config\MercadoPagoGatewayConfig;
use App\Bundles\PaymentBundle\Exception\InvalidPaymentConfigurationException;

class MercadoPagoPaymentMethodsResolver
{
    public function __construct(
        private readonly MercadoPagoGatewayConfig $config
    ) {}

    public function resolve(): array
    {
        $excludedMethods = [];
        $excludedTypes   = [];

        $pixEnabled        = $this->config->isPixEnabled();
        $creditCardEnabled = $this->config->isCreditCardEnabled();
        $ticketEnabled     = $this->config->isTicketEnabled();

        // Validação crítica
        if (!$pixEnabled && !$creditCardEnabled && !$ticketEnabled) {
            throw new InvalidPaymentConfigurationException(
                'Nenhum método de pagamento habilitado no Mercado Pago.'
            );
        }

        if (!$pixEnabled) {
            $excludedMethods[] = ['id' => 'pix'];
        }

        if (!$creditCardEnabled) {
            $excludedTypes[] = ['id' => 'credit_card'];
        }

        if (!$ticketEnabled) {
            $excludedTypes[] = ['id' => 'ticket'];
        }

        return [
            'excluded_payment_methods' => $excludedMethods,
            'excluded_payment_types'   => $excludedTypes,
            'installments'             => 1,
        ];
    }
}
