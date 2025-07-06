<?php
// src/Enum/TokenPurpose.php

namespace App\Enum;

enum TokenPurpose: string
{
    case PASSWORD_RESET = 'password_reset';
    case EMAIL_VERIFICATION = 'email_verification';
    case REMEMBER_ME = 'remember_me';
}