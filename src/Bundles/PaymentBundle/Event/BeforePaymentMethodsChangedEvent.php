<?php

namespace App\Bundles\PaymentBundle\Event;

use App\Bundles\PaymentBundle\Entity\PaymentMethods;
use Symfony\Contracts\EventDispatcher\Event;

class BeforePaymentMethodsChangedEvent extends Event
{
    public const NAME = 'payment.before_methods_changed';

    public function __construct(
        private readonly PaymentMethods $paymentMethods
    ) {}

    public function getPaymentMethods(): PaymentMethods { return $this->paymentMethods; }
}