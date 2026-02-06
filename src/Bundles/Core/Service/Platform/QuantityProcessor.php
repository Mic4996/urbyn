<?php

namespace App\Bundles\Core\Service\Platform;

use App\Enum\UnitType;

class QuantityProcessor
{
    /**
     * Transforma o inteiro do banco de volta em string formatada para o cliente.
     */
    public function formatFromInteger(int $value, UnitType $type): string
    {
        $formatter = new \NumberFormatter('pt_BR', \NumberFormatter::DECIMAL);

        if ($type->isUnit()) {
            // Unidades: Inteiros puros (Ex: 1.250)
            $formatter->setAttribute(\NumberFormatter::MIN_FRACTION_DIGITS, 0);
            $formatter->setAttribute(\NumberFormatter::MAX_FRACTION_DIGITS, 0);
            
            return $formatter->format($value);
        }

        if ($type->isKilogram()) {
            // Quilos: 1505 (gramas) -> 1,505 (kg)
            $kilos = $value / 1000;

            $formatter->setAttribute(\NumberFormatter::MIN_FRACTION_DIGITS, 3);
            $formatter->setAttribute(\NumberFormatter::MAX_FRACTION_DIGITS, 3);

            return $formatter->format($kilos);
        }

        return (string) $value;
    }
    
    /**
     * Converte ex: o input (1,505) para o inteiro do banco (1505)
     */
    public function processToInteger(mixed $value, UnitType $type): int
    {
        if (empty($value)) return 0;

        // Limpeza de sufixos
        $cleanValue = str_ireplace(['kg', 'un', ' '], '', strtolower((string)$value));

        if ($type->isUnit()) {
            // Para UNIDADE: O ponto é SEMPRE milhar. "1.000" deve virar "1000".
            // Removemos qualquer ponto ou vírgula, pois unidades são inteiras.
            $cleanValue = str_replace(['.', ','], '', $cleanValue);
        } else {
            // Para QUILOGRAMA: Lógica de milhar vs decimal
            if (str_contains($cleanValue, ',') && str_contains($cleanValue, '.')) {
                // Se tem os dois, o ponto é milhar: 1.000,500 -> 1000,500
                $cleanValue = str_replace('.', '', $cleanValue);
            } elseif (substr_count($cleanValue, '.') > 1) {
                // Se tem vários pontos, são milhares: 1.000.000 -> 1000000
                $cleanValue = str_replace('.', '', $cleanValue);
            }
            
            // No fim, a vírgula vira ponto decimal para o PHP entender
            $cleanValue = str_replace(',', '.', $cleanValue);
        }

        $floatValue = (float) $cleanValue;

        return $type->isKilogram() 
            ? (int) round($floatValue * 1000) 
            : (int) round($floatValue);
    }
}