<?php

namespace App\Exception;

use Symfony\Component\HttpKernel\Exception\HttpException;

/**
 * Exceção lançada quando o acesso a um recurso é negado por segurança/permissão,
 * mas permite especificar uma rota de redirecionamento em vez de apenas um erro 403 padrão.
 */
class AccessDeniedException extends HttpException
{
    public function __construct(
        string $message = 'Acesso negado ao recurso solicitado.',
        private readonly ?string $redirectRoute = null,
        private readonly array $redirectParams = [],
        ?\Throwable $previous = null,
        array $headers = [],
        int $code = 0
    ) {
        // Usa o código 403 (Forbidden) para indicar acesso negado
        parent::__construct(403, $message, $previous, $headers, $code);
    }

    /**
     * Retorna o nome da rota para onde o usuário deve ser redirecionado em caso de falha.
     */
    public function getRedirectRoute(): ?string
    {
        return $this->redirectRoute;
    }

    /**
     * Retorna os parâmetros a serem usados na rota de redirecionamento.
     */
    public function getRedirectParams(): array
    {
        return $this->redirectParams;
    }
}
