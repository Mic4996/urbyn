<?php

namespace App\Exception;

use App\Contracts\RedirectableExceptionInterface;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Throwable;

class ResolverParamException extends HttpException implements RedirectableExceptionInterface
{
    public function __construct(
        private readonly string $paramName,
        string $message,
        private readonly ?string $redirectRoute = null,
        private readonly array $redirectParams = [],
        private readonly bool $autoRedirect = false, 
        int $statusCode = 404,
        ?Throwable $previous = null,
        array $headers = []
    ) {
        // Uso correto do construtor da classe pai HttpException
        parent::__construct($statusCode, $message, $previous, $headers);
    }

    public function getParamName(): string
    {
        return $this->paramName;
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
