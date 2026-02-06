<?php

namespace App\Bundles\Core\Validator\Constraints;

use App\Enum\UnitType;
use App\Helper\NumberHelper;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\Validator\Constraint;
use Symfony\Component\Validator\ConstraintValidator;

class MinQuantityForKilogramValidator extends ConstraintValidator
{
    public function validate($value, Constraint $constraint): void
    {
        if (!$constraint instanceof MinQuantityForKilogram) {
            return;
        }

        // O valor agora chega como INT (gramas) do Transformer
        if ($value === null || $value === '') {
            return;
        }

        $root = $this->context->getRoot();
        if (!$root instanceof FormInterface) {
            return;
        }

        $unitType = $root->get('unitType')->getData();

        if ($unitType === UnitType::KILOGRAM) {

            // Mínimo não pode ser maior que o estoque disponível
            if ($root->has('quantityAvailable')) {
                $stock = $root->get('quantityAvailable')->getData();
                if ($stock !== null && $value > $stock) {
                    $this->context->buildViolation($constraint->maxMessage)
                        ->setParameter('{{ limit }}', sprintf("%s do (estoque disponível)", NumberHelper::formatQuantity($stock, UnitType::KILOGRAM->value)))
                        ->addViolation();
                    return;
                }
            }

            // Minimo
            if ($value < $constraint->minGrams) {
                $this->context->buildViolation($constraint->minMessage)
                    ->setParameter('{{ limit }}', NumberHelper::formatQuantity($constraint->minGrams, UnitType::KILOGRAM->value))
                    ->addViolation();
                return;
            }

            // Maximo
            if ($value > $constraint->maxGrams) {
                $this->context->buildViolation($constraint->maxMessage)
                    ->setParameter('{{ limit }}', NumberHelper::formatQuantity($constraint->maxGrams, UnitType::KILOGRAM->value))
                    ->addViolation();
                return;
            }
        }
    }
}
