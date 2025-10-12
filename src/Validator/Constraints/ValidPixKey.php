<?php

// src/Validator/Constraints/ValidPixKey.php
namespace App\Validator\Constraints;

use Symfony\Component\Validator\Constraint;

#[\Attribute]
class ValidPixKey extends Constraint
{
    public string $message = 'A chave Pix "{{ value }}" é inválida para o tipo "{{ type }}".';
}
