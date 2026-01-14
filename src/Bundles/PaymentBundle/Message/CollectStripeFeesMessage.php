<?php

namespace App\Bundles\PaymentBundle\Message;

class CollectStripeFeesMessage
{
    public function __construct(
        private string $paymentIntentId
    ) {}

    public function getPaymentIntentId(): string
    {
        return $this->paymentIntentId;
    }
}