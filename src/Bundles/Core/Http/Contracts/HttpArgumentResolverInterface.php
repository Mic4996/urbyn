<?php

namespace App\Bundles\Core\Http\Contracts;

use App\Bundles\Core\Http\ParamIdentifier;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\ControllerMetadata\ArgumentMetadata;

/**
 * Interface base para padronizar resolvers HTTP customizados.
 * 
 * Garante consistência entre resolvers que utilizam ParamIdentifier,
 * contextos de acesso e validação de parâmetros.
 */
interface HttpArgumentResolverInterface
{
    /**
     * Determina se o resolver suporta o tipo de argumento atual.
     */
    public function supports(ArgumentMetadata $argument): bool;

    /**
     * Cria e valida um identificador de parâmetro a partir do Request.
     */
    public function createIdentifier(Request $request, array $possibleKeys): ParamIdentifier;

    /**
     * Verifica se o contexto da requisição é válido para este resolver.
     */
    public function isValidContext(?string $context): bool;

    /**
     * Lida com falhas de resolução e lança exceções padronizadas.
     *
     * @param string $message Mensagem de erro
     * @param ParamIdentifier $identifier Identificador usado
     * @param Request $request Requisição atual
     * @param array $failConfig Configuração de rota de fallback
     * @param int $statusCode Código HTTP da falha
     */
    public function fail(
        string $message,
        ParamIdentifier $identifier,
        Request $request,
        array $failConfig,
        int $statusCode = 400
    ): never;
}
