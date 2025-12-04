<?php

namespace App\Enum;

/**
 * @deprecated Esta classe será substituída por App\Bundles\PaymentBundle\Enum\UsageType.
 *             Use App\Bundles\PaymentBundle\Enum\UsageType em vez desta.
 */
enum UsageType: string
{
    case LICENSED = 'licensed';
    case METERED = 'metered';
}