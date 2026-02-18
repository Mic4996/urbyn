<?php

namespace App\Bundles\PaymentBundle\Message;

final class SyncMercadoPagoPaymentMessage
{
    public function __construct(
        private readonly string $localPaymentId,
        private readonly ?int $resourceId = null
    ) {}

    public function getLocalPaymentId(): string
    {
        return $this->localPaymentId;
    }

    public function getResourceId(): ?int
    {
        return $this->resourceId;
    }
}