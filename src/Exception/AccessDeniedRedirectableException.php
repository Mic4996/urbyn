<?php

namespace App\Exception;

use App\Contracts\RedirectableExceptionInterface;
use Symfony\Component\HttpKernel\Exception\HttpException;

/**
 * Exceção lançada quando o acesso a um recurso é negado por segurança/permissão,
 * mas permite especificar uma rota de redirecionamento em vez de apenas um erro 403 padrão.
 */
class AccessDeniedRedirectableException extends HttpException implements RedirectableExceptionInterface
{
    public function __construct(
        string $message = 'Acesso negado ao recurso solicitado.',
        private readonly ?string $redirectRoute = null,
        private readonly array $redirectParams = [],
        private readonly bool $autoRedirect = false, 
        int $statusCode = 403,
        ?\Throwable $previous = null,
        array $headers = [],
        int $code = 0
    ) {
        // Usa o código 403 (Forbidden) para indicar acesso negado
        parent::__construct($statusCode, $message, $previous, $headers, $code);
    }

    public function getRedirectRoute(): ?string
    {
        return $this->redirectRoute;
    }

    public function getRedirectParams(): array
    {
        return $this->redirectParams;
    }

    public function isAutoRedirect(): bool
    {
        return $this->autoRedirect && $this->redirectRoute !== null;
    }
}
