<?php

namespace App\Security\Exception;

use RuntimeException;

class CustomerIdAlreadyInUseException extends RuntimeException
{
    /**
     * Construtor da exceção CustomerIdAlreadyInUseException.
     *
     * @param string $message A mensagem da exceção.
     * @param int    $code    Opcional. O código da exceção.
     * @param \Throwable $previous Opcional. A exceção anterior usada para encadeamento.
     */
    public function __construct(string $message = "O customer ID Stripe já está em uso por outro usuário.", int $code = 0, ?\Throwable $previous = null)
    {
        parent::__construct($message, $code, $previous);
    }
}