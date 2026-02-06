<?php

namespace App\Helper;

use App\Enum\UnitType;
use NumberFormatter;
use App\Exception\UserFacingException;

/**
 * Helper para lidar com a conversão de strings numéricas formatadas (ex: BRL com vírgula)
 * para tipos float (para cálculo) ou strings de alta precisão (para armazenamento no Doctrine/DB).
 */
class NumberHelper
{
    private const LOCALE = 'pt_BR'; // Localização padrão (vírgula como decimal)
    private const DECIMAL_PRECISION = 3; // Precisão para quantidades (kg, litros, etc.)
    private const CURRENCY_PRECISION = 2; // Precisão para moeda (R$)

    /**
     * Formata um valor float para exibição no formato localizado (pt_BR) para DECIMAIS.
     *
     * @param float $value O valor float a ser formatado.
     * @param int $decimals O número de casas decimais (ex: 0 para unidades, 3 para kg).
     * @return string A string formatada (ex: "1.234").
     */
    public static function formatDecimalForDisplay(float $value, int $decimals = 0): string
    {
        $formatter = new NumberFormatter(self::LOCALE, NumberFormatter::DECIMAL);
        
        $formatter->setAttribute(NumberFormatter::MIN_FRACTION_DIGITS, $decimals);
        $formatter->setAttribute(NumberFormatter::MAX_FRACTION_DIGITS, $decimals);
        
        return $formatter->format($value);
    }

    /**
     * Converte uma string formatada (ex: "1.234,56") para float usando NumberFormatter.
     * Esta é uma alternativa mais robusta a normalizeToFloat(), especialmente para entradas complexas.
     *
     * @param string $value A string de entrada do usuário.
     * @return float|false O valor numérico ou false se a conversão falhar.
     */
    public static function parseLocalizedNumber(string $value): float|false
    {
        $formatter = new NumberFormatter(self::LOCALE, NumberFormatter::DECIMAL);
        
        // O NumberFormatter::parse retorna float ou false em caso de falha.
        return $formatter->parse($value);
    }

    /**
     * Formata um valor numérico para exibição no formato de moeda brasileira (R$).
     *
     * @param float|string|null $value O valor a ser formatado.
     * @param bool $withSymbol Incluir o símbolo R$ no início.
     * @return string O valor formatado (ex: "1.234,50" ou "R$ 1.234,50").
     */
    public static function formatToBRL(float|string|null $value, bool $withSymbol = true): string
    {
        // 1. Converte o valor para float primeiro, se for string (formato DB)
        if (!is_numeric($value) || $value === null) {
            $value = 0.0;
        }

        $formatter = new NumberFormatter(self::LOCALE, NumberFormatter::CURRENCY);
        
        // Define a moeda como BRL para garantir que o NumberFormatter use o ponto de milhar e a vírgula decimal.
        $formatter->setTextAttribute(NumberFormatter::CURRENCY_CODE, 'BRL');

        $formatted = $formatter->formatCurrency((float)$value, 'BRL');
        
        // O formatCurrency já adiciona o 'R$' e o espaço, mas vamos lidar com a opção $withSymbol.
        if ($withSymbol) {
            return $formatted;
        }
        
        // Se não quiser o símbolo, remove 'R$' e o espaço inicial (ou final, dependendo da configuração do SO)
        // O NumberFormatter em 'pt_BR' geralmente retorna 'R$ X,XX'
        return str_replace(['R$', ' '], '', $formatted);
    }

    /**
     * Normaliza uma string de valor numérico (incluindo BRL 1.000,00) para um float padrão PHP.
     *
     * @param string|null $value O valor formatado pelo usuário (ex: "4.556,66").
     * @return float O valor numérico com ponto decimal (ex: 4556.66).
     */
    public static function normalizeToFloat(?string $value): float
    {
        if (empty($value)) {
            return 0.0;
        }
        
        // Remove separadores de milhar (ponto) e substitui a vírgula (decimal BRL) por ponto (decimal PHP).
        // Ex: "4.556,66" -> "4556,66" -> "4556.66"
        $cleanedValue = str_replace(['.', ','], ['', '.'], $value);

        return (float) $cleanedValue;
    }

    /**
     * Converte uma string formatada (ex: "1.234,56") para float, usando a formatação pt_BR.
     * * @param string|null $value O valor formatado pelo usuário.
     * @return float O valor numérico para cálculos.
     * @throws UserFacingException Se o valor não puder ser parseado.
     */
    /* public static function convertFormattedStringToFloat(?string $value): float
    {
        if (empty($value)) {
            return 0.0;
        }

        // Limpa a string: Remove espaços, unidades de medida e caracteres não essenciais.
        $cleanedString = trim(preg_replace('/[^\d,\.]/', '', $value));

        // Padroniza o separador decimal antes de parsear:
        // Se a string tem ponto mas não tem vírgula (formato americano), 
        // trata-se como formato americano para evitar que o NumberFormatter confunda 
        // o ponto com separador de milhar.
        if (str_contains($cleanedString, '.') && !str_contains($cleanedString, ',')) {
            // Se o formato é 1234.56, tratamos como float diretamente
            $floatValue = (float) $cleanedString;
            return $floatValue;
        }
        
        // Se a string contém vírgula (formato brasileiro), usa NumberFormatter
        $formatter = new NumberFormatter(self::LOCALE, NumberFormatter::DECIMAL);
        
        // Parseia a string limpa usando a locale pt_BR (vírgula como decimal)
        $parsedValue = $formatter->parse($cleanedString);

        if ($parsedValue === false) {
            // Em vez de uma exceção genérica, você pode lançar uma exceção de validação de formulário
            throw new UserFacingException('Valor inválido. Por favor, insira um número válido (ex: 100,00 ou 0,500).');
        }
        
        return (float) $parsedValue;
    } */

    /**
     * Converte um float para uma string de alta precisão no formato do banco de dados (ponto decimal).
     * * @param float $value O valor numérico.
     * @param int $precision O número de casas decimais (2 para moeda, 3 para quantidade).
     * @return string O valor formatado para DB (ex: "1234.560").
     */
    public static function convertFloatToDbString(float $value, int $precision = self::CURRENCY_PRECISION): string
    {
        return number_format($value, $precision, '.', '');
    }

    /**
     * @deprecated use QuantityProcessor->formatFromInteger
     */
    public static function formatQuantity(int $value, string $type): string
    {
        // Criamos o formatador no padrão brasileiro (pt_BR)
        $formatter = new \NumberFormatter('pt_BR', \NumberFormatter::DECIMAL);

        if ($type === UnitType::UNIT->value) {
            // Unidades: sem decimais (10.000 un)
            $formatter->setAttribute(\NumberFormatter::MIN_FRACTION_DIGITS, 0);
            $formatter->setAttribute(\NumberFormatter::MAX_FRACTION_DIGITS, 0);
            
            return $formatter->format($value);
        }

        if ($type === UnitType::KILOGRAM->value) {
            // Quilos: convertemos gramas (inteiro) de volta para quilo (float)
            // 10.000.000 / 1000 = 10000.0
            $kilos = $value / 1000;

            // Forçamos 3 casas decimais (10.000,000 kg)
            $formatter->setAttribute(\NumberFormatter::MIN_FRACTION_DIGITS, 3);
            $formatter->setAttribute(\NumberFormatter::MAX_FRACTION_DIGITS, 3);

            return $formatter->format($kilos);
        }

        return (string) $value;
    }
}