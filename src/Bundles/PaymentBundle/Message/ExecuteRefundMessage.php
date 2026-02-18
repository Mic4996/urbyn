<?php

namespace App\Bundles\PaymentBundle\Message;

use App\Enum\ActionSource;

final class ExecuteRefundMessage
{
    public function __construct(
        private readonly int $paymentId,
        private readonly ActionSource $source,
        private readonly string $reason,
        private readonly ?int $amount = null
    ) {}

    public function getPaymentId(): int 
    { 
        return $this->paymentId; 
    }

    public function getSource(): ActionSource 
    { 
        return $this->source; 
    }

    public function getReason(): string 
    { 
        return $this->reason; 
    }

    public function getAmount(): ?int 
    { 
        return $this->amount; 
    }
}