<?php

namespace App\Validator;

use App\Helper\ValidateCPFCNPJ;
use Symfony\Component\Validator\Constraint;
use Symfony\Component\Validator\ConstraintValidator;

class CpfValidator extends ConstraintValidator
{
    public function validate($value, Constraint $constraint): void
    {
        // Se o campo estiver vazio, a responsabilidade de erro é do NotBlank
        if (null === $value || '' === $value) {
            return;
        }

        // Instancia o Helper
        $validador = new ValidateCPFCNPJ($value);

        if (!$validador->valida()) {
            $this->context->buildViolation($constraint->message)
                ->setParameter('{{ value }}', $value)
                ->addViolation();
        }
    }
}