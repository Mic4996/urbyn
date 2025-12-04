<?php

namespace App\Factory;

use Stripe\StripeClient;
use Symfony\Component\DependencyInjection\ParameterBag\ParameterBagInterface;

/**
 * @deprecated Use App\Bundles\PaymentBundle\Factory\StripeClientFactory instead.
 */
class StripeClientFactory
{
    private string $secretKey;
    private ?StripeClient $client = null;

    public function __construct(ParameterBagInterface $parameterBag)
    {
        $this->secretKey = $parameterBag->get('stripe.secret_key');
    }

    public function create(): StripeClient
    {
        if ($this->client === null) {
            $this->client = new StripeClient($this->secretKey);
        }

        return $this->client;
    }
}
