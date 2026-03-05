<?php

namespace App\Bundles\Core\Form\DataTransformer;

use Symfony\Component\Form\DataTransformerInterface;

class PhoneTransformer implements DataTransformerInterface
{
    /**
     * Transforma o valor do Banco (dígitos) para o Form (máscara)
     */
    public function transform($value): string
    {
        if (null === $value || '' === $value) {
            return '';
        }

        // Formata 11999999999 para (11) 99999-9999
        if (strlen($value) === 11) {
            return sprintf(
                '(%s) %s-%s',
                substr($value, 0, 2),
                substr($value, 2, 5),
                substr($value, 7)
            );
        }

        return $value;
    }

    /**
     * Transforma o valor do Form (máscara) para o Banco (dígitos)
     */
    public function reverseTransform($value): string
    {
        if (!$value) {
            return '';
        }

        // Remove tudo que não é número (Limpeza para o banco)
        return preg_replace('/\D/', '', $value);
    }
}