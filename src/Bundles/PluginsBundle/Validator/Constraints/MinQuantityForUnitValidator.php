<?php

namespace App\Bundles\PluginsBundle\Validator\Constraints;

use App\Bundles\PluginsBundle\Enum\Booking\UnitType;
use NumberFormatter;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\Validator\Constraint;
use Symfony\Component\Validator\ConstraintValidator;

class MinQuantityForUnitValidator extends ConstraintValidator
{
    public function validate($value, Constraint $constraint): void
    {
        if (!$constraint instanceof MinQuantityForUnit) {
            return;
        }

        if ($value === null || $value === '') {
            return;
        }

        $numeric = (new NumberFormatter('pt_BR', NumberFormatter::DECIMAL))->parse($value);
        if ($numeric === false) {
            $this->context->buildViolation('A quantidade informada não é um número válido.')
                ->addViolation();
            return;
        }

        // Tenta obter unitType do form root
        $root = $this->context->getRoot();
        $unitValue = null;
        if ($root instanceof FormInterface && $root->has('unitType')) {
            $unitType = $root->get('unitType')->getData();
        }

        // Normaliza enum para string se necessário
        $unitValue = $unitType instanceof UnitType ? $unitType->value : $unitType;

        if ($unitValue === UnitType::UNIT->value) {
            if($constraint->min !== null && $numeric < $constraint->min) {
                $this->context->buildViolation($constraint->minMessage)
                    ->setParameter('{{ min }}', $this->formatValueForDisplay($constraint->min))
                    ->addViolation();
            }

            // Tenta obter quantityAvailable do form root
            if ($root instanceof FormInterface && $root->has('displayQuantityAvailable')) {
                $quantityAvailable = $root->get('displayQuantityAvailable')->getData();
            }

            $quantityAvailable = (new NumberFormatter('pt_BR', NumberFormatter::DECIMAL))->parse($quantityAvailable);
            if ($quantityAvailable === false) {
                return;
            }
            if($numeric > $quantityAvailable) {
                $this->context->buildViolation($constraint->maxMessage)
                    ->setParameter('{{ max }}', sprintf("(%s un) da quantidade disponível", $this->formatValueForDisplay($quantityAvailable)))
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
    function formatValueForDisplay(float $value): string
    {
        // Cria um formatador para a localidade 'pt_BR' (português do Brasil)
        $formatter = new NumberFormatter('pt_BR', NumberFormatter::DECIMAL);
        
        // Para unidades, sem casas decimais
        $formatter->setAttribute(NumberFormatter::MIN_FRACTION_DIGITS, 0);
        $formatter->setAttribute(NumberFormatter::MAX_FRACTION_DIGITS, 0);
        
        return $formatter->format($value);
    }
}