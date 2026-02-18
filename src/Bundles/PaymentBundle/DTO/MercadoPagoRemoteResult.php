<?php

namespace App\Bundles\PaymentBundle\DTO;

class MercadoPagoRemoteResult
{
    public function __construct(
        public readonly string $mpId,
        public readonly string $status,
        public readonly string $statusDetail,
        public readonly ?\DateTimeImmutable $dateApproved,
        public readonly string $paymentTypeId, // credit_card, ticket, pix...
        public readonly float $transactionAmount,
        public readonly string $externalReference,
    ) {}

    public function isApproved(): bool
    {
        return $this->status === 'approved';
    }
}