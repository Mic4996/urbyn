<?php

namespace App\Bundles\PaymentBundle\Provider;

use App\Bundles\PaymentBundle\Config\PaymentGatewayRegistry;
use App\Bundles\PaymentBundle\Config\PaymentBundleGlobalConfig;

/**
 * Provedor de informações comerciais e de configuração dos gateways de pagamento.
 */
class GatewayConfigurationProvider 
{
    public function __construct(
        private PaymentGatewayRegistry $gatewayRegistry,
        private PaymentBundleGlobalConfig $globalConfig
    ) {}

    /**
     * Retorna a lista de gateways habilitados com seus respectivos métodos e taxas.
     */
    public function getActiveGatewaysData(array $allowedGateways): array
    {
        $data = [];
        foreach ($this->gatewayRegistry->getEnabledGateways() as $gateway) {
            if (!in_array($gateway->getGateway()->value, $allowedGateways)) {
                continue;
            }

            $data[] = [
                'gateway' => $gateway->getGateway()->value,
                'display_name' => $gateway->getDisplayName(),
                'methods' => $this->resolveGatewayMethods($gateway),
            ];
        }
        return $data;
    }

    public function getGlobalFees(): array
    {
        return [
            'percent' => $this->globalConfig->getPlatformFeePercent(),
            'fixed'   => $this->globalConfig->getPlatformFeeFixed(),
        ];
    }

    private function resolveGatewayMethods($gateway): array
    {
        $methods = [];
        if ($gateway->isCreditCardEnabled()) {
            $methods[] = [
                'icon' => 'lucide:credit-card',
                'name' => 'Cartão de Crédito',
                'percentage' => $gateway->getCreditCardPercentageFee(),
                'fixed' => $gateway->getCreditCardFixedFee(),
                'international_extra' => $gateway->getCreditCardInternationalExtra(),
            ];
        }
        
        if ($gateway->isPixEnabled()) {
            $methods[] = [
                'icon' => 'lucide:scan-line',
                'name' => 'Pix',
                'percentage' => $gateway->getPixPercentageFee(),
                'fixed' => $gateway->getPixFixedFee(),
                'international_extra' => null,
            ];
        }

        if ($gateway->isTicketEnabled()) {
            $methods[] = [
                'icon' => 'lucide:ticket',
                'name' => 'Boleto',
                'percentage' => $gateway->getTicketPercentageFee(),
                'fixed' => $gateway->getTicketFixedFee(),
                'international_extra' => null,
            ];
        }

        return $methods;
    }
}