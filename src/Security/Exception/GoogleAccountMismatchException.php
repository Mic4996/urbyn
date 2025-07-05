<?php

namespace App\Security\Exception;

use Symfony\Component\HttpKernel\Exception\HttpException;

class GoogleAccountMismatchException extends HttpException
{
    public function __construct(string $message = "E-mail da conta Google não corresponde ao seu e-mail cadastrado.", array $context = [])
    {
        parent::__construct(403, $message, null, [], 0);
        $this->context = $context;
    }

    private array $context = [];

    public function getContext(): array
    {
        return $this->context;
    }
}
