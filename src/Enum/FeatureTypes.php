<?php

namespace App\Enum;

enum FeatureTypes: string
{
    case PLUGIN_STORE = 'plugin-store';
    case PREMIUM_SUPPORT = 'premium-support';
    case ADDITIONAL_ADDRESS_1 = 'additional_address_1';
    case ADDITIONAL_ADDRESS_2 = 'additional_address_2';
}