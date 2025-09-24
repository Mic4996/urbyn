<?php

namespace App\Bundles\PluginsBundle\Validator\Constraints;

use App\Bundles\PluginsBundle\Enum\Booking\UnitType;
use NumberFormatter;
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
        $unitType = null;
        $root = $this->context->getRoot();
        if ($root instanceof FormInterface && $root->has('unitType')) {
            $unitType = $root->get('unitType')->getData();
        }
        
        // Normaliza enum para string se necessário
        $unitValue = $unitType instanceof UnitType ? $unitType->value : $unitType;

        if ($unitValue === UnitType::KILOGRAM->value) {

            // Tenta obter quantityAvailable do form root
            $quantityAvailable = null;
            if ($root instanceof FormInterface && $root->has('displayQuantityAvailable')) {
                $quantityAvailable = $root->get('displayQuantityAvailable')->getData();
            }
            
            $quantityAvailable = (new NumberFormatter('pt_BR', NumberFormatter::DECIMAL))->parse($quantityAvailable);
            if ($quantityAvailable === false) {
                return;
            }

            if($numeric > $quantityAvailable) {
                $this->context->buildViolation($constraint->maxMessage)
                    ->setParameter('{{ max }}', sprintf("(%s kg) da quantidade disponível", $this->formatValueForDisplay($quantityAvailable)))
                    ->addViolation();
            }elseif($numeric > $constraint->max) {
                $this->context->buildViolation($constraint->maxMessage)
                    ->setParameter('{{ max }}', $this->formatValueForDisplay($constraint->max))
                    ->addViolation();
            }

            // Verificar se a quantidade minima e maior que a quantidade maxima em numeric
            $minQuantity = null;
            $root = $this->context->getRoot();
            if ($root instanceof FormInterface && $root->has('displayMinQuantity')) {
                $minQuantity = $root->get('displayMinQuantity')->getData();
            }

            $minQuantity = (new NumberFormatter('pt_BR', NumberFormatter::DECIMAL))->parse($minQuantity);
            if ($minQuantity === false) {
                return;
            }

            if ($minQuantity > $numeric) {
                $this->context->buildViolation('A quantidade máx. reservável não pode ser menor que a quantidade mín. reservável.')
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
        
        // Define o número de casas decimais para 3 para garantir a exibição de 0,100
        $formatter->setAttribute(NumberFormatter::MIN_FRACTION_DIGITS, 3);
        $formatter->setAttribute(NumberFormatter::MAX_FRACTION_DIGITS, 3);
        
        return $formatter->format($value);
    }
}
