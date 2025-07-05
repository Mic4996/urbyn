<?php

namespace App\Security\Exception;

use Symfony\Component\HttpKernel\Exception\HttpException;

class GoogleAccountConnectionException extends HttpException
{
    private array $context;

    public function __construct(
        string $message = 'Não foi possível conectar sua conta do Google.',
        array $context = []
    ) {
        parent::__construct(400, $message, null, [], 0);
        $this->context = $context;
    }

    public function getContext(): array
    {
        return $this->context;
    }
}
