<?php

namespace App\Bundles\Core\Validator\Constraints;

use App\Enum\UnitType;
use App\Helper\NumberHelper;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\Validator\Constraint;
use Symfony\Component\Validator\ConstraintValidator;

class MaxQuantityForUnitValidator extends ConstraintValidator
{
    public function validate($value, Constraint $constraint): void
    {
        if (!$constraint instanceof MaxQuantityForUnit) {
            return;
        }

        // O valor já é um inteiro (un) vindo do Transformer
        if ($value === null || $value === '') {
            return;
        }

        $root = $this->context->getRoot();
        if (!$root instanceof FormInterface) {
            return;
        }

        $unitType = $root->has('unitType') ? $root->get('unitType')->getData() : null;

        if ($unitType === UnitType::UNIT) {

            if ($root->has('quantityAvailable')) {
                $stock = $root->get('quantityAvailable')->getData();

                // Ambos são inteiros, comparação direta e segura
                if ($stock !== null && $value > $stock) {
                    $this->context->buildViolation($constraint->maxMessage)
                        ->setParameter('{{ limit }}', sprintf("%s do (estoque disponível)", NumberHelper::formatQuantity($stock, UnitType::UNIT->value)))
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
                    ->setParameter('{{ limit }}', NumberHelper::formatQuantity($constraint->max, UnitType::UNIT->value))
                    ->addViolation();
                return;
            }

            // Minimo
            if ($value < $constraint->min) {
                $this->context->buildViolation($constraint->minMessage)
                    ->setParameter('{{ limit }}', NumberHelper::formatQuantity($constraint->min, UnitType::UNIT->value))
                    ->addViolation();
                return;
            }
        }
    }
}
