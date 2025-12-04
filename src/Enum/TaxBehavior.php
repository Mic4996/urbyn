<?php

namespace App\Enum;

/**
 * @deprecated Use App\Bundles\PaymentBundle\Enum\TaxBehavior instead.
 */
enum TaxBehavior: string
{
    case EXCLUSIVE = 'exclusive';
    case INCLUSIVE = 'inclusive';
    case UNSPECIFIED = 'unspecified';
}
