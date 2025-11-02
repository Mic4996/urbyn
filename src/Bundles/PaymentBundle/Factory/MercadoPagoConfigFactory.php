<?php

namespace App\Bundles\PaymentBundle\Factory;

use App\Bundles\PaymentBundle\Config\MercadoPagoGatewayConfig;
use Psr\Log\LoggerInterface;
use MercadoPago\MercadoPagoConfig;

class MercadoPagoConfigFactory
{
    public function __construct(
        private readonly LoggerInterface $logger,
        private readonly MercadoPagoGatewayConfig $config
    ) {}

    public function create(): void
    {
        $this->logger->info('[PaymentBundle] Inicializando configuração Mercado Pago.');

        $accessToken = $this->config->getAccessToken();
        $testMode = $this->config->isTestMode();

        // Define o ambiente e o token globais
        MercadoPagoConfig::setAccessToken($accessToken);
        MercadoPagoConfig::setRuntimeEnviroment(
            $testMode ? MercadoPagoConfig::LOCAL : MercadoPagoConfig::SERVER
        );
    }
}
