<?php

namespace App\Bundles\PaymentBundle\Refund\Registry;

use App\Bundles\PaymentBundle\Entity\Payment;
use App\Bundles\PaymentBundle\Enum\Gateway;
use App\Enum\ActionSource;

interface PaymentRefundInterface
{
    public function supports(Gateway $gateway): bool;
    public function refund(Payment $payment, ActionSource $source, int $amount, string $reason): bool;
}