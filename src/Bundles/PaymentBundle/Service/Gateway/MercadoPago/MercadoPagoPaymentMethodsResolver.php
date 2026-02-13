<?php

namespace App\Bundles\PaymentBundle\Service\Gateway\MercadoPago;

use App\Bundles\PaymentBundle\Config\MercadoPagoGatewayConfig;
use App\Bundles\PaymentBundle\Exception\InvalidPaymentConfigurationException;

class MercadoPagoPaymentMethodsResolver
{
    public function __construct(
        private readonly MercadoPagoGatewayConfig $config
    ) {}

    /**
     * Resolve as configurações de pagamento, permitindo definir um método preferencial.
     * * @param string|null $preferredOption Ex: 'pix'
     */
    public function resolve(?string $preferredOption = null): array
    {
        $excludedMethods = [];
        $excludedTypes   = [];

        $methods = [
            'pix'         => $this->config->isPixEnabled(),
            'credit_card' => $this->config->isCreditCardEnabled(),
            'ticket'      => $this->config->isTicketEnabled(),
        ];

        // Validação crítica
        if (!array_filter($methods)) {
            throw new InvalidPaymentConfigurationException(
                'Nenhum método de pagamento habilitado no Mercado Pago.'
            );
        }

        // Monta exclusões
        if (!$methods['pix']) $excludedMethods[] = ['id' => 'pix'];
        if (!$methods['credit_card']) $excludedTypes[] = ['id' => 'credit_card'];
        if (!$methods['ticket']) $excludedTypes[] = ['id' => 'ticket'];

        $response = [
            'excluded_payment_methods' => $excludedMethods,
            'excluded_payment_types'   => $excludedTypes,
            'installments'             => 1,
        ];

        // Define a preferência apenas se ela estiver habilitada no sistema
        if ($preferredOption && ($methods[$preferredOption] ?? false) && $preferredOption === 'pix') {
            $response['default_payment_method_id'] = $preferredOption;
        }

        return $response;
    }
}
