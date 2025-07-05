<?php

namespace App\Security\Exception;

use Symfony\Component\HttpKernel\Exception\HttpException;

class GoogleAccountAlreadyLinkedException extends HttpException
{
    private array $context;

    public function __construct(
        string $message = "Esta conta do Google já está conectada a outro usuário.",
        array $context = []
    ) {
        parent::__construct(409, $message, null, [], 0); // 409 Conflict
        $this->context = $context;
    }

    public function getContext(): array
    {
        return $this->context;
    }
}
