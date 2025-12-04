<?php

namespace App\Helper\Console;

use Symfony\Component\Console\Helper\HelperInterface;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Question\ChoiceQuestion;

/**
 * Classe helper para lidar com menus interativos (ChoiceQuestion)
 * com suporte a comparação robusta de strings (acentos, emojis, maiúsculas, etc).
 */
class ChoiceStringHelper
{
    /**
     * Normaliza uma string removendo acentos, emojis e caracteres especiais.
     */
    public static function normalize(string $text): string
    {
        // Remove emojis e símbolos gráficos comuns
        $text = preg_replace('/[\x{1F300}-\x{1F6FF}\x{1F900}-\x{1F9FF}\x{2600}-\x{26FF}]/u', '', $text);

        // Converte acentos para ASCII (ex: ç → c, á → a)
        $text = iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $text);

        // Remove espaços duplicados e trim
        $text = preg_replace('/\s+/', ' ', trim($text));

        // Converte para minúsculas
        return mb_strtolower($text);
    }

    /**
     * Compara duas strings ignorando acentos, emojis e maiúsculas/minúsculas.
     */
    public static function equals(string $a, string $b): bool
    {
        return self::normalize($a) === self::normalize($b);
    }

    /**
     * Verifica se a string A contém a string B (ambas normalizadas).
     */
    public static function contains(string $haystack, string $needle): bool
    {
        return str_contains(self::normalize($haystack), self::normalize($needle));
    }

    /**
     * Retorna a chave correspondente à opção escolhida.
     *
     * @param string $selection Texto selecionado pelo usuário.
     * @param array<string, string> $options Opções [chave => label].
     * @return string|null
     */
    public static function findKey(string $selection, array $options): ?string
    {
        foreach ($options as $key => $label) {
            if (self::equals($selection, $label)) {
                return $key;
            }
        }
        return null;
    }

    /**
     * Cria um ChoiceQuestion interativo e retorna a chave selecionada.
     *
     * @param HelperInterface $helper
     * @param InputInterface $input
     * @param OutputInterface $output
     * @param string $question Pergunta principal (ex: "Selecione uma ação:")
     * @param array<string, string> $options Lista de opções [chave => label].
     * @param string|null $defaultKey Chave padrão (opcional).
     *
     * @return string|null Retorna a chave da opção escolhida.
     */
    public static function ask(
        HelperInterface $helper,
        InputInterface $input,
        OutputInterface $output,
        string $question,
        array $options,
        ?string $defaultKey = null
    ): ?string {
        // Define índice numérico padrão para ChoiceQuestion
        $labels = array_values($options);

        $defaultIndex = null;
        if ($defaultKey !== null && isset($options[$defaultKey])) {
            $defaultIndex = array_search($options[$defaultKey], $labels, true);
        }

        // Cria e faz a pergunta
        $choiceQuestion = new ChoiceQuestion($question, $labels, $defaultIndex);
        $selection = $helper->ask($input, $output, $choiceQuestion);

        // Resolve a chave escolhida com base na string retornada
        return self::findKey($selection, $options);
    }
}
