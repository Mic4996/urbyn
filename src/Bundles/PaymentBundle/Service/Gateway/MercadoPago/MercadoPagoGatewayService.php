<?php

namespace App\Bundles\PaymentBundle\Service\Gateway\MercadoPago;

use App\Bundles\PaymentBundle\Contract\PaymentGatewayInterface;
use Psr\Log\LoggerInterface;
use App\Bundles\PaymentBundle\Factory\MercadoPagoConfigFactory;

/**
 * Implementação do gateway Mercado Pago.
 */
class MercadoPagoGatewayService implements PaymentGatewayInterface
{
    public function __construct(
        private readonly MercadoPagoConfigFactory $configFactory,
        private readonly LoggerInterface $logger
    ) {}

}