<?php

declare(strict_types=1);

namespace App\Bundles\PaymentBundle\DTO;

class StripeConnectManualDTO
{
    /**
     * @var string|null O ID da conta Stripe a ser conectada manualmente (ex: acct_xxxxxxxx...).
     */
    public ?string $accountId = null;

    /**
     * @var string|null O PIN de segurança de 4 dígitos para reconexão.
     */
    public ?string $securityPin = null;
}