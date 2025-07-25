<?php

namespace App\Enum;

enum TaxBehavior: string
{
    case EXCLUSIVE = 'exclusive';
    case INCLUSIVE = 'inclusive';
    case UNSPECIFIED = 'unspecified';
}
