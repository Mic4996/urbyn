<?php

namespace App\Bundles\Core\Form\DataTransformer;

use App\Bundles\Core\Service\Platform\QuantityProcessor;
use App\Enum\UnitType;
use Symfony\Component\Form\DataTransformerInterface;

class QuantityTransformer implements DataTransformerInterface
{
    /**
     * Do Banco para o Formulário
     * O banco envia 2000 (gramas) ou 10 (unidades)
     */
    public function transform($value): mixed
    {
        // Se for nulo, campo vazio
        if (null === $value || $value === '') {
            return '';
        }

        // Como o seu JS no projeto Urbyn já cuida da máscara e da conversão 
        // visual (ex: divide por 1000 se for kg), apenas garantimos que 
        // o valor enviado ao input seja a string do inteiro puro.
        return (string) $value;
    }

    public function reverseTransform($value): mixed
    {
        if (null === $value || $value === '') return 0;

        $type = UnitType::extractFromDisplayString($value);

        return (new QuantityProcessor())->processToInteger($value, $type);
    }
}