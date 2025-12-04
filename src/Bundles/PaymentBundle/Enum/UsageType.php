<?php

namespace App\Bundles\PaymentBundle\Enum;

enum UsageType: string
{
    case LICENSED = 'licensed';
    case METERED = 'metered';
}