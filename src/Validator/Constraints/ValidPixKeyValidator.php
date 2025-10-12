<?php

// src/Validator/Constraints/ValidPixKeyValidator.php
namespace App\Validator\Constraints;

use App\Bundles\PaymentBundle\Enum\PixKeyType;
use App\Helper\ValidateCPFCNPJ;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\Validator\Constraint;
use Symfony\Component\Validator\ConstraintValidator;

class ValidPixKeyValidator extends ConstraintValidator
{
    public function validate($value, Constraint $constraint)
    {
        if (null === $value || '' === $value) {
            return;
        }

        $type = null;
        $root = $this->context->getRoot();
        if ($root instanceof FormInterface && $root->has('pixKeyType')) {
            $type = $root->get('pixKeyType')->getData();
        }

        $isValid = match ($type) {
            PixKeyType::EMAIL => filter_var($value, FILTER_VALIDATE_EMAIL),
            PixKeyType::PHONE => $this->isValidPixPhone($value),
            //PixKeyType::CPF => preg_match('/^\d{11}$/', $value) && isValidCpf($value),
            PixKeyType::CNPJ => $this->isValidCpfCnpj($value),
            //PixKeyType::RANDOM => preg_match('/^[0-9a-fA-F-]{32,36}$/', $value),
            default => false,
        };

        if (!$isValid) {
            $this->context->buildViolation($constraint->message)
                ->setParameter('{{ value }}', $value)
                ->setParameter('{{ type }}', $type instanceof PixKeyType ? $type->getLabel() : $type)
                ->addViolation();
        }
    }

    private function isValidCpfCnpj(string $value): bool
    {
        if (empty($value)) {
            return false;
        }

        $cpfCnpj = new ValidateCPFCNPJ($value);

        if (!$cpfCnpj->valida()) {
            return false;
        }

        return true;
    }

    private function isValidPixPhone(string $value): bool
    {
        if (empty($value)) {
            return false;
        }

        // Remove tudo que não é número
        $digits = preg_replace('/\D/', '', $value);

        // Remove o código do país +55 se existir
        if (str_starts_with($digits, '55')) {
            $digits = substr($digits, 2);
        }

        // Deve ter 10 ou 11 dígitos (DDD + número)
        if (!preg_match('/^\d{10,11}$/', $digits)) {
            return false;
        }

        // DDD válido (01–99, mas no Brasil 11–99)
        $ddd = (int) substr($digits, 0, 2);
        if ($ddd < 11 || $ddd > 99) {
            return false;
        }

        // Se for celular (11 dígitos), deve começar com 9
        if (strlen($digits) === 11 && substr($digits, 2, 1) !== '9') {
            return false;
        }

        return true;
    }

}
