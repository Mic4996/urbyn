<?php

namespace App\Builder\Contracts;

use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;

/**
 * Interface para classes cuja única responsabilidade é executar uma ação de API
 * e devolver uma JsonResponse.
 */
interface ApiActionInterface
{
    /**
     * Executa a lógica da ação.
     * @return JsonResponse
     */
    public function execute(Request $request, array $options = []): JsonResponse;
}
