<?php

namespace App\Helper;

class FormIdHelper
{
    public static function feedbackId(string $fieldId): string
    {
        return $fieldId.'_feedback';
    }
}
