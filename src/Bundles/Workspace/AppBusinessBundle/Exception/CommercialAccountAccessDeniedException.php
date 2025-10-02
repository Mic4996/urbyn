<?php

namespace App\Bundles\Workspace\AppBusinessBundle\Exception;

use App\Contracts\RedirectableExceptionInterface;
use Symfony\Component\HttpKernel\Exception\HttpException;

class CommercialAccountAccessDeniedException extends HttpException implements RedirectableExceptionInterface
{
    public function __construct(
        private readonly ?string $redirectRoute = null,
        private readonly array $redirectParams = [],
        string $message = 'Você não tem permissão para acessar este perfil comercial.',
        private readonly bool $autoRedirect = false,
        ?\Throwable $previous = null,
        array $headers = [],
        int $code = 0
    ) {
        parent::__construct(403, $message, $previous, $headers, $code);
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
        return $this->autoRedirect;
    }
}
