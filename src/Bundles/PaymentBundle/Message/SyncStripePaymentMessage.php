<?php

namespace App\Bundles\PaymentBundle\Message;

final class SyncStripePaymentMessage
{
    public function __construct(
        private readonly ?string $paymentIntentId
    ) {}

    public function getPaymentIntentId(): ?string
    {
        return $this->paymentIntentId;
    }
}