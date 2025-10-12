<?php

namespace App\Bundles\PaymentBundle\Factory;

use Stripe\StripeClient;
use Psr\Log\LoggerInterface;
use Symfony\Component\DependencyInjection\ParameterBag\ParameterBagInterface;

class StripeClientFactory
{
    private string $secretKey;
    private ?StripeClient $client = null;

    public function __construct(
        private readonly LoggerInterface $logger,
        ParameterBagInterface $parameterBag)
    {
        $this->secretKey = $parameterBag->get('payment_bundle.gateways.stripe.secret_key');
    }

    public function create(): StripeClient
    {
        if ($this->client === null) {
            $this->logger->info('[PaymentBundle] Inicializando StripeClient.');
            $this->client = new StripeClient($this->secretKey);
        }

        return $this->client;
    }
}
