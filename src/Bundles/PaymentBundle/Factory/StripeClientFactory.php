<?php

namespace App\Bundles\PaymentBundle\Factory;

use App\Bundles\PaymentBundle\Config\StripeGatewayConfig;
use Stripe\StripeClient;
use Psr\Log\LoggerInterface;

class StripeClientFactory
{
    private ?StripeClient $client = null;

    public function __construct(
        private readonly LoggerInterface $logger,
        private readonly StripeGatewayConfig $config,
    ){}

    public function create(): StripeClient
    {
        if ($this->client === null) {
            $this->logger->info('[PaymentBundle] Inicializando StripeClient.');
            $this->client = new StripeClient($this->config->getSecretKey());
        }

        return $this->client;
    }
}
