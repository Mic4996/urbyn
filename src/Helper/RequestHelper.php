<?php

namespace App\Helper;

use Symfony\Component\HttpFoundation\Request;

class RequestHelper
{
    /**
     * Obtem os dados de paginação a partir de uma solicitação HTTP.
     *
     * @param Request $request A solicitação HTTP com os parâmetros de paginação.
     * @return array Um array contendo os detalhes de paginação:
     *  - currentPage: página atual (padrão: 1).
     *  - limitRows: número de registros por página (padrão: 5, máximo: 10).
     *  - q: valor da consulta de pesquisa (se fornecido).
     *  - offset: índice do primeiro registro na página atual.
     */
    public static function getPagination(Request $request, int $limitRows = 5): array
    {
        $currentPage = max(1, $request->query->getInt('page_number', 1));
        $limitRows = min(max(1, $request->query->getInt('limit_rows', $limitRows)), 10);
        $q = $request->query->get('q', null);
        
        return [
            'currentPage' => $currentPage,
            'limitRows' => $limitRows,
            'q' => is_string($q) ? trim($q) : null,
            'offset' => ($currentPage - 1) * $limitRows,
        ];
    }

    /**
     * Adiciona um filtro de enumeração se o valor da chave existir na solicitação.
     *
     * @param Request $request A solicitação HTTP.
     * @param string|null $enumClass A classe de enumeração.
     * @param string $key A chave da solicitação.
     * @param array $filters O array de filtros a ser preenchido.
     * @param string $filterKey A chave do filtro (opcional).
     */
    private static function addFilterIfValid(
        Request $request, 
        array &$filters, 
        string $key, 
        ?string $filterKey = null,
        ?string $enumClass = null
        ): void {
        if ($request->query->has($key) && $request->query->get($key) !== '') {
            $value = $request->query->get($key);
            // Se a classe de enumeração não for fornecida, adicione o valor diretamente
            if ($enumClass === null) {
                $filters[$key] = $value;
                return;
            }
            try {
                $enumValue = $enumClass::from($value);
                $filterKey = $filterKey ?? $key;
                $filters[$filterKey] = $enumValue;
            } catch (\ValueError | \TypeError | \InvalidArgumentException $e) {
                // Logar o erro ou tratar de outra forma, se necessário
                // Exemplo: Log::warning("Valor inválido para $key: $value");
            }
        }
    }

}