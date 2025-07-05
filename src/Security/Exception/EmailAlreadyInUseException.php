<?php
// src/Security/Exception/EmailAlreadyInUseException.php

namespace App\Security\Exception;

/**
 * Lançada quando uma tentativa de registro ocorre com um e-mail que já existe.
 */
class EmailAlreadyInUseException extends \InvalidArgumentException
{
    public function __construct(string $email, int $code = 0, ?\Throwable $previous = null)
    {
        // Criamos uma mensagem de erro amigável que será usada no formulário.
        $message = sprintf('O e-mail "%s" já está em uso.', $email);
        
        parent::__construct($message, $code, $previous);
    }
}