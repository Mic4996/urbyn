<?php

namespace App\Bundles\PaymentBundle\Enum;

enum PaymentContextType: string
{
    case ORDER = 'order';
    //case SUBSCRIPTION = 'subscription';
}
