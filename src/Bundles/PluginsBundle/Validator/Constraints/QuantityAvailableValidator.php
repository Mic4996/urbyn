<?php

namespace App\Bundles\PluginsBundle\Validator\Constraints;

use App\Bundles\PluginsBundle\Enum\Booking\UnitType;
use App\Helper\NumberHelper;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\Validator\Constraint;
use Symfony\Component\Validator\ConstraintValidator;
use NumberFormatter;

class QuantityAvailableValidator extends ConstraintValidator
{
    public function validate($value, Constraint $constraint): void
    {
        if (!$constraint instanceof QuantityAvailable) {
            return;
        }

        if ($value === null || $value === '') {
            return;
        }

        $formatter = new NumberFormatter('pt_BR', NumberFormatter::DECIMAL);
        $numeric = $formatter->parse($value);
        if ($numeric === false) {
            $this->context->buildViolation('A quantidade informada não é um número válido.')
                ->addViolation();
            return;
        }
        
        // Tenta obter unitType do form root
        $unitType = null;
        $root = $this->context->getRoot();
        if ($root instanceof FormInterface && $root->has('unitType')) {
            $unitType = $root->get('unitType')->getData();
        }

        // Normaliza enum para string se necessário
        $unitValue = $unitType instanceof UnitType ? $unitType->value : $unitType;

        if ($unitValue === UnitType::KILOGRAM->value) {
            // Valida apenas para KILOGRAM
            if ($numeric < $constraint->minKg) {
                $this->context->buildViolation($constraint->minKgMessage)
                    ->setParameter('{{ minKg }}', NumberHelper::formatDecimalForDisplay($constraint->minKg, 3))
                    ->addViolation();
            }
            if ($numeric > $constraint->maxKg) {
                $this->context->buildViolation($constraint->maxKgMessage)
                    ->setParameter('{{ maxKg }}', NumberHelper::formatDecimalForDisplay($constraint->maxKg, 3))
                    ->addViolation();
            }
        } elseif ($unitValue === UnitType::UNIT->value) {
            // Valida apenas para UNIT
            if ($numeric < $constraint->minUnit) {
                $this->context->buildViolation($constraint->minUnitMessage)
                    ->setParameter('{{ minUnit }}', NumberHelper::formatDecimalForDisplay($constraint->minKg, 0))
                    ->addViolation();
            }
            if ($numeric > $constraint->maxUnit) {
                $this->context->buildViolation($constraint->maxUnitMessage)
                    ->setParameter('{{ maxUnit }}', NumberHelper::formatDecimalForDisplay($constraint->maxKg, 0))
                    ->addViolation();
            }
        }
    }
}
