<?php

namespace App\Bundles\PaymentBundle\Util;

class StripeIdHelper
{
    public static function isSession(string $id): bool
    {
        return str_starts_with($id, 'cs_');
    }

    public static function isIntent(string $id): bool
    {
        return str_starts_with($id, 'pi_');
    }
}