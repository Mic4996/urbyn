<?php

// src/Validator/Constraints/ValidOrderNoteValidator.php
namespace App\Validator\Constraints;

use Symfony\Component\Validator\Constraint;
use Symfony\Component\Validator\ConstraintValidator;

class ValidOrderNoteValidator extends ConstraintValidator
{
    public function validate($value, Constraint $constraint): void
    {
        if ($value === null || $value === '') {
            return;
        }

        // Regex que permite letras, números, pontuação e espaços
        $pattern = '/^[A-Za-z0-9À-ÖØ-öø-ÿ.,!?()$€¥% \r\n-]{0,500}$/u';

        if (!preg_match($pattern, $value)) {
            $this->context->buildViolation($constraint->message)
                ->addViolation();
        }
    }
}
