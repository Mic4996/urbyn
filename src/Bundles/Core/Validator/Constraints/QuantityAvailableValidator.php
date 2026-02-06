<?php

namespace App\Bundles\Core\Validator\Constraints;

use App\Enum\UnitType;
use App\Helper\NumberHelper;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\Validator\Constraint;
use Symfony\Component\Validator\ConstraintValidator;

class QuantityAvailableValidator extends ConstraintValidator
{
    public function validate($value, Constraint $constraint): void
    {
        if (!$constraint instanceof QuantityAvailable) {
            return;
        }

        // Se o valor for nulo ou vazio, o NotBlank (se houver) cuida disso
        if ($value === null || $value === '') {
            return;
        }

        /** @var int $value O valor aqui já é o inteiro (gramas ou un) processado pelo Transformer */
        $unitType = null;
        $root = $this->context->getRoot();
        
        if ($root instanceof FormInterface && $root->has('unitType')) {
            $unitType = $root->get('unitType')->getData();
        }

        // Se for KILOGRAM, comparamos Gramas
        if ($unitType === UnitType::KILOGRAM) {
            if ($value < $constraint->minGrams) {
                $this->context->buildViolation($constraint->minKgMessage)
                    ->setParameter('{{ limit }}', NumberHelper::formatQuantity($constraint->minGrams, UnitType::KILOGRAM->value))
                    ->addViolation();
                return;
            }
            if ($value > $constraint->maxGrams) {
                $this->context->buildViolation($constraint->maxKgMessage)
                    ->setParameter('{{ limit }}', NumberHelper::formatQuantity($constraint->maxGrams, UnitType::KILOGRAM->value))
                    ->addViolation();
                return;
            }
        } else {
            // Caso contrário, tratamos como UNIT
            if ($value < $constraint->minUnit) {
                $this->context->buildViolation($constraint->minUnitMessage)
                    ->setParameter('{{ limit }}', NumberHelper::formatQuantity($constraint->minUnit, UnitType::UNIT->value))
                    ->addViolation();
                return;
            }
            if ($value > $constraint->maxUnit) {
                $this->context->buildViolation($constraint->maxUnitMessage)
                    ->setParameter('{{ limit }}', NumberHelper::formatQuantity($constraint->maxUnit, UnitType::UNIT->value))
                    ->addViolation();
                return;
            }
        }
    }
}
