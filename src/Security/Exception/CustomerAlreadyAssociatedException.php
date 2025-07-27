<?php

namespace App\Security\Exception;

use RuntimeException;

class CustomerAlreadyAssociatedException extends RuntimeException
{
    /**
     * Construtor da exceção CustomerAlreadyAssociatedException.
     *
     * @param string $message A mensagem da exceção.
     * @param int    $code    Opcional. O código da exceção.
     * @param \Throwable $previous Opcional. A exceção anterior usada para encadeamento.
     */
    public function __construct(string $message = "O usuário já possui um customer ID Stripe associado.", int $code = 0, ?\Throwable $previous = null)
    {
        parent::__construct($message, $code, $previous);
    }
}