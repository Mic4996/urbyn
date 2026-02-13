<?php

namespace App\Bundles\PaymentBundle\Contract;

use App\Bundles\PaymentBundle\Entity\Payment;
use App\Bundles\PaymentBundle\Enum\Gateway;
use App\Bundles\PaymentBundle\Enum\PaymentStatus;

interface GatewaySyncInterface
{
    public function supports(Gateway $gateway): bool;
    public function getRemoteStatus(Payment $payment): ?PaymentStatus;
}