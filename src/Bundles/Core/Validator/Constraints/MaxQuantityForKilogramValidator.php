<?php

namespace App\Bundles\Core\Validator\Constraints;

use App\Enum\UnitType;
use App\Helper\NumberHelper;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\Validator\Constraint;
use Symfony\Component\Validator\ConstraintValidator;

class MaxQuantityForKilogramValidator extends ConstraintValidator
{
    public function validate($value, Constraint $constraint): void
    {
        if (!$constraint instanceof MaxQuantityForKilogram) {
            return;
        }

        // O valor já chega como int (gramas) do Transformer
        if ($value === null || $value === '') {
            return;
        }

        $root = $this->context->getRoot();
        if (!$root instanceof FormInterface) {
            return;
        }

        if (!$root->has('unitType') || $root->get('unitType')->getData() !== UnitType::KILOGRAM) {
            return;
        }

        if ($root->has('quantityAvailable')) {
            $stock = $root->get('quantityAvailable')->getData();

            // Ambos são inteiros, comparação direta e segura
            if ($stock !== null && $value > $stock) {
                $this->context->buildViolation($constraint->maxMessage)
                    ->setParameter('{{ limit }}', sprintf("%s do (estoque disponível)", NumberHelper::formatQuantity($stock, UnitType::KILOGRAM->value)))
                    ->addViolation();
                return;
            }
        }

        // Validar relação: Min não pode ser maior que Max
        if ($root->has('minQuantity')) {
            $minQuantity = $root->get('minQuantity')->getData();
            if ($minQuantity !== null && $minQuantity > $value) {
                $this->context->buildViolation('A quantidade Máx. não pode ser menor que a quantidade Mín.')
                    ->addViolation();
                return;
            }
        }

        // Maximo
        if ($value > $constraint->max) {
            $this->context->buildViolation($constraint->maxMessage)
                ->setParameter('{{ limit }}', NumberHelper::formatQuantity($constraint->max, UnitType::KILOGRAM->value))
                ->addViolation();
            return;
        }

        // Minimo
        if ($value < $constraint->min) {
            $this->context->buildViolation($constraint->minMessage)
                ->setParameter('{{ limit }}', NumberHelper::formatQuantity($constraint->min, UnitType::KILOGRAM->value))
                ->addViolation();
            return;
        }
    }
}

