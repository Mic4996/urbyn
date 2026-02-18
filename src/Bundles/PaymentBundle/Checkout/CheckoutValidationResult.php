<?php

namespace App\Bundles\PaymentBundle\Checkout;

final class CheckoutValidationResult
{
    public function __construct(
        private readonly bool $allowed,
        private readonly ?string $message = null,
    ) {}

    public static function allow(): self
    {
        return new self(true);
    }

    public static function deny(string $message): self
    {
        return new self(false, $message);
    }

    public function isAllowed(): bool
    {
        return $this->allowed;
    }

    public function getMessage(): ?string
    {
        return $this->message;
    }
}
