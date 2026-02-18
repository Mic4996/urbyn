<?php

namespace App\Bundles\PaymentBundle\Provider;

use App\Bundles\PaymentBundle\Config\PaymentGatewayRegistry;
use App\Bundles\PaymentBundle\Config\PaymentBundleGlobalConfig;
use App\Bundles\PaymentBundle\Enum\Gateway;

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
            $gatewayName = $gateway->getGateway()->value; // ex: 'stripe' ou 'mercadopago'

            if (!in_array($gatewayName, $allowedGateways)) {
                continue;
            }

            $data[] = [
                'gateway' => $gatewayName,
                'display_name' => $gateway->getDisplayName(),
                'methods' => $this->resolveGatewayMethods($gateway),
                'is_reimbursable' => ($gatewayName === Gateway::STRIPE->value), 
            ];
        }
        return $data;
    }

    public function getGlobalFees(): array
    {
        return [
            'percent' => $this->globalConfig->getPlatformFeePercent(),
            'fixed'   => $this->globalConfig->getPlatformFeeFixed() / 100,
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
                'fixed' => $gateway->getCreditCardFixedFee() / 100,
                'international_extra' => $gateway->getCreditCardInternationalExtra(),
            ];
        }
        
        if ($gateway->isPixEnabled()) {
            $methods[] = [
                'icon' => 'lucide:scan-line',
                'name' => 'Pix',
                'percentage' => $gateway->getPixPercentageFee(),
                'fixed' => $gateway->getPixFixedFee() / 100,
                'international_extra' => null,
            ];
        }

        if ($gateway->isTicketEnabled()) {
            $methods[] = [
                'icon' => 'lucide:ticket',
                'name' => 'Boleto',
                'percentage' => $gateway->getTicketPercentageFee(),
                'fixed' => $gateway->getTicketFixedFee() / 100,
                'international_extra' => null,
            ];
        }

        return $methods;
    }
}