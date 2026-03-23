<?php

namespace App\Bundles\Core\Form\DataTransformer;

use Symfony\Component\Form\DataTransformerInterface;

class CpfTransformer implements DataTransformerInterface
{
    /**
     * Do Banco para o Formulário (Transforma 12345678901 em 123.456.789-01)
     */
    public function transform($value): string
    {
        // Se for nulo, retorna vazio
        if (null === $value) {
            return '';
        }

        // Se for um resource (BINARY do banco), converte para string
        if (is_resource($value)) {
            $value = stream_get_contents($value);
        }

        // Garante que o valor é string para as funções seguintes
        $value = (string) $value;

        if (empty($value)) {
            return '';
        }

        // Se o valor já tiver pontos (falha de validação ou já formatado), retorna ele mesmo
        if (str_contains($value, '.')) {
            return $value;
        }

        // Formatação para exibição (000.000.000-00)
        // Usamos um regex que limpa qualquer coisa antes de formatar
        $clean = preg_replace('/\D/', '', $value);
        
        if (strlen($clean) === 11) {
            return preg_replace("/(\d{3})(\d{3})(\d{3})(\d{2})/", "$1.$2.$3-$4", $clean);
        }

        return $value;
    }

    /**
     * Do Formulário para o Banco (Transforma 123.456.789-01 em 12345678901)
     */
    public function reverseTransform($value): string
    {
        if (null === $value) return '';
        return preg_replace('/[^0-9]/', '', $value);
    }
}