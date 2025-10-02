<?php

namespace App\Support\Router;

use App\Exception\AccessDeniedException;
use App\Exception\ResolverParamNotFoundException; // Assumindo esta exceção de sua estrutura
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * Trait para auxiliar Guards e Resolvers a lançar exceções que contêm
 * uma rota de falha para redirecionamento.
 * * * IMPORTANTE: O Kernel do Symfony deve estar configurado para capturar 
 * ResolverParamNotFoundException e AccessDeniedException e executar o redirecionamento.
 */
trait RedirectableExceptionTrait
{
    /**
     * Lança ResolverParamNotFoundException se o item não for encontrado.
     * * @param string $redirectRoute Rota nomeada para redirecionar em caso de falha.
     * @param array $redirectParams Parâmetros para a rota de falha (ex: commercial_handle).
     * @param string $errorMessage Mensagem de erro.
     */
    protected function throwResolverNotFoundException(string $redirectRoute, array $redirectParams, string $errorMessage): never
    {
        throw new ResolverParamNotFoundException($redirectRoute, $redirectParams, $errorMessage);
    }
    
    /**
     * Lança NotFoundHttpException para erros gerais (ex: parâmetro de rota inválido).
     */
    protected function throwNotFoundException(string $message): never
    {
        throw new NotFoundHttpException($message);
    }

    /**
     * Cria e lança uma exceção de Acesso Negado (AccessDeniedException), que é
     * capturada pelo listener de Kernel Exceptions para redirecionamento.
     *
     * @param string $message Mensagem de erro a ser exibida.
     * @param string|null $failRoute Rota nomeada para redirecionar.
     * @param array $failParams Parâmetros para a rota de falha.
     * @throws AccessDeniedException
     */
    protected function createAccessDeniedException(string $message, ?string $failRoute = null, array $failParams = []): AccessDeniedException
    {
        return new AccessDeniedException($message, $failRoute, $failParams);
    }
}
