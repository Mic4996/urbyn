<?php

namespace App\Exception;

use Symfony\Component\HttpKernel\Exception\HttpException;

/**
 * @deprecated Use App\Exception\ResolverParamException instead.
 */
class ResolverParamNotFoundException extends HttpException
{
    public function __construct(
        private readonly string $redirectRoute,
        private readonly array $redirectParams = [],
        string $message = 'Item não encontrado.',
        ?\Throwable $previous = null,
        array $headers = [],
        int $code = 0
    ) {
        trigger_error(
            'ResolverParamNotFoundException está deprecated, use ResolverParamException.',
            E_USER_DEPRECATED
        );
        parent::__construct(404, $message, $previous, $headers, $code);
    }

    public function getRedirectRoute(): string
    {
        return $this->redirectRoute;
    }

    public function getRedirectParams(): array
    {
        return $this->redirectParams;
    }
}
