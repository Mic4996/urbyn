<?php

namespace App\Bundles\PaymentBundle\Service\Gateway\Stripe;

use App\Bundles\PaymentBundle\Contract\PaymentGatewayInterface;
use App\Bundles\PaymentBundle\Factory\StripeClientFactory;
use Psr\Log\LoggerInterface;
use Stripe\StripeClient;

/**
 * Implementação do gateway Stripe.
 */
class StripeGatewayService implements PaymentGatewayInterface
{
    private StripeClient $stripeClient;

    public function __construct(
        private readonly StripeClientFactory $stripeClientFactory,
        private readonly LoggerInterface $logger
    ) {
        $this->stripeClient = $this->stripeClientFactory->create();
    }
}