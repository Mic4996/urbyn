<?php

namespace App\Bundles\PluginsBundle\Validator\Constraints;

use App\Bundles\PluginsBundle\Enum\Booking\UnitType;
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
                    ->setParameter('{{ minKg }}', $this->formatValueForDisplay($constraint->minKg, $unitType))
                    ->addViolation();
            }
            if ($numeric > $constraint->maxKg) {
                $this->context->buildViolation($constraint->maxKgMessage)
                    ->setParameter('{{ maxKg }}', $this->formatValueForDisplay($constraint->maxKg, $unitType))
                    ->addViolation();
            }
        } elseif ($unitValue === UnitType::UNIT->value) {
            // Valida apenas para UNIT
            if ($numeric < $constraint->minUnit) {
                $this->context->buildViolation($constraint->minUnitMessage)
                    ->setParameter('{{ minUnit }}', $this->formatValueForDisplay($constraint->minUnit, $unitType))
                    ->addViolation();
            }
            if ($numeric > $constraint->maxUnit) {
                $this->context->buildViolation($constraint->maxUnitMessage)
                    ->setParameter('{{ maxUnit }}', $this->formatValueForDisplay($constraint->maxUnit, $unitType))
                    ->addViolation();
            }
        }
    }

    /**
     * Converte um valor float para uma string formatada para exibição em pt_BR.
     *
     * @param float $value O valor float a ser formatado.
     * @return string A string formatada.
     */
    function formatValueForDisplay(float $value, UnitType $unitType): string
    {
        // Cria um formatador para a localidade 'pt_BR' (português do Brasil)
        $formatter = new NumberFormatter('pt_BR', NumberFormatter::DECIMAL);
        
        // Define o número de casas decimais para 3 para garantir a exibição de 0,100
        if ($unitType === UnitType::KILOGRAM) {
            $formatter->setAttribute(NumberFormatter::MIN_FRACTION_DIGITS, 3);
            $formatter->setAttribute(NumberFormatter::MAX_FRACTION_DIGITS, 3);
        } else {
            // Para unidades, sem casas decimais
            $formatter->setAttribute(NumberFormatter::MIN_FRACTION_DIGITS, 0);
            $formatter->setAttribute(NumberFormatter::MAX_FRACTION_DIGITS, 0);
        }
        
        return $formatter->format($value);
    }
}
