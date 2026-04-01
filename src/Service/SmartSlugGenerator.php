<?php

namespace App\Service;

use Cocur\Slugify\SlugifyInterface;

/**
 * Classe para gerar e validar slugs "inteligentes".
 *
 * Um slug inteligente é otimizado para ser legível, ter um tamanho controlado
 * e garantir unicidade em um determinado contexto (ex: banco de dados).
 * O formato padrão é `palavra.outrapalavra`.
 */
class SmartSlugGenerator
{
    public const MAX_LENGTH_COMMERCIAL_HANDLE = 20;

    public function __construct(
        private SlugifyInterface $slugify
    ) {}

    /**
     * Gera um slug inteligente baseado no texto base, limitando o tamanho
     * e garantindo unicidade através de um callback.
     *
     * @param string $base Texto base para gerar o slug.
     * @param callable(string $slug): bool $isUniqueCallback Callback que verifica a unicidade. Deve retornar `true` se o slug for único, `false` caso contrário.
     * @param int $maxLength Tamanho máximo do slug final.
     * @return string O slug gerado e único.
     */
    public function generate(
        string $base,
        callable $isUniqueCallback,
        int $maxLength = 20
    ): string {
        // Remove caracteres especiais (como &) trocando por espaço para garantir o split correto
        $cleanBase = preg_replace('/[^a-zA-Z0-9\s]/', ' ', $base);
        
        // Normaliza e quebra o texto base em palavras (agora o split funciona sobre o espaço criado)
        $words = preg_split('/\s+/', strtolower(trim($cleanBase)), -1, PREG_SPLIT_NO_EMPTY);
        $normalizedWords = array_map(fn($w) => $this->slugify->slugify($w), $words);

        // Otimização: Junta a última palavra com a penúltima se for muito curta (ex: "e", "de")
        $count = count($normalizedWords);
        if ($count >= 2 && strlen(end($normalizedWords)) <= 2) {
            $normalizedWords[$count - 2] .= array_pop($normalizedWords);
        }

        // Monta o slug base
        $handle = '';
        foreach ($normalizedWords as $i => $word) {
            $part = $i === 0 ? $word : '.' . $word;
            if (strlen($handle . $part) > $maxLength) {
                break;
            }
            $handle .= $part;
        }
        $baseHandle = trim($handle, '.');

        // REGRA URBYN: Se for uma única palavra (sem ponto), força um sufixo aleatório
        // Isso garante que passe na regex ^[a-z0-9]+(?:\.[a-z0-9]+)+$
        if (!str_contains($baseHandle, '.')) {
            $randomSuffix = substr(str_shuffle('abcdefghijklmnopqrstuvwxyz0123456789'), 0, 4);
            
            // Verifica se cabe o ".xxxx". Se não couber, corta a base.
            $neededSpace = strlen($randomSuffix) + 1; // +1 do ponto
            if (strlen($baseHandle) + $neededSpace > $maxLength) {
                $baseHandle = substr($baseHandle, 0, $maxLength - $neededSpace);
            }
            
            $baseHandle .= '.' . $randomSuffix;
        }

        // Garante a unicidade
        $finalHandle = $baseHandle;
        $i = 1;
        while (!$isUniqueCallback($finalHandle)) {
            $suffix = (string)$i;
            $trimmedHandle = substr($baseHandle, 0, $maxLength - strlen($suffix));
            $finalHandle = $trimmedHandle . $suffix;
            $i++;
        }

        return $finalHandle;

/*         // Monta o slug base, respeitando o tamanho máximo
        $handle = '';
        foreach ($normalizedWords as $i => $word) {
            $part = $i === 0 ? $word : '.' . $word;
            if (strlen($handle . $part) > $maxLength) {
                break;
            }
            $handle .= $part;
        }
        $baseHandle = trim($handle, '.');

        // Garante a unicidade, adicionando um sufixo numérico se necessário
        $finalHandle = $baseHandle;
        $i = 1;
        while (!$isUniqueCallback($finalHandle)) {
            $suffix = (string)$i;
            // Abre espaço para o sufixo, aparando o final do slug base
            $trimmedHandle = substr($baseHandle, 0, $maxLength - strlen($suffix));
            $finalHandle = $trimmedHandle . $suffix;
            $i++;
        }

        return $finalHandle; */
    }

    /**
     * Valida um slug existente contra as regras de formato e unicidade.
     *
     * Útil para validar slugs inseridos manualmente pelo usuário.
     *
     * @param string $slug O slug a ser validado.
     * @param callable(string $slug): bool $isUniqueCallback Callback para verificar se o slug já existe. Deve retornar `true` se for único, `false` caso contrário.
     * @param int $maxLength Tamanho máximo permitido para o slug.
     * @return bool Retorna `true` se o slug tiver um formato válido e for único, `false` caso contrário.
     */
    public function validate(
        string $slug,
        callable $isUniqueCallback,
        int $maxLength = 20
    ): bool {
        // Valida o tamanho máximo
        if (strlen($slug) > $maxLength) {
            return false;
        }

        // Valida o formato com Regex.
        // O padrão exige que o slug comece com um caractere alfanumérico e
        // seja seguido por zero ou mais grupos de ".palavra".
        // Isso impede slugs como ".invalido", "invalido.", "invalido" ou "duplo..ponto".
        $pattern = '/^[a-z0-9]+(?:\.[a-z0-9]+)+$/';
        if (!preg_match($pattern, $slug)) {
            return false;
        }

        // Se o formato e tamanho são válidos, verifica a unicidade
        return $isUniqueCallback($slug);
    }

    public static function isValidHandleCommercial(string $handle): bool
    {
        // Valida o tamanho máximo
        if (strlen($handle) > self::MAX_LENGTH_COMMERCIAL_HANDLE) {
            return false;
        }

        // Valida o formato com Regex.
        // O padrão exige que o slug comece com um caractere alfanumérico e
        // seja seguido por zero ou mais grupos de ".palavra".
        // Isso impede slugs como ".invalido", "invalido.", "invalido" ou "duplo..ponto".
        $pattern = '/^[a-z0-9]+(?:\.[a-z0-9]+)+$/';
        return preg_match($pattern, $handle) === 1;
    }
}
