<?php

namespace App\Enum;

enum UsageType: string
{
    case LICENSED = 'licensed';
    case METERED = 'metered';
}