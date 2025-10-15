<?php

// src/Validator/Constraints/ValidOrderNote.php
namespace App\Validator\Constraints;

use Symfony\Component\Validator\Constraint;

/**
 * @Annotation
 */
class ValidOrderNote extends Constraint
{
    public string $message = 'Use apenas letras, números e pontuação comum. Remova símbolos inválidos ou tags HTML.';
}
