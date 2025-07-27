<?php

namespace App\Security\Exception;

use Exception;
use Throwable;

class UserNotFoundException extends Exception
{
    /**
     * Construtor da exceção UserNotFoundException.
     *
     * @param string $message A mensagem da exceção.
     * @param int    $code    O código da exceção.
     * @param Throwable $previous A exceção anterior usada para encadeamento.
     */
    public function __construct($message = "Usuário não encontrado.", $code = 0, ?Throwable $previous = null)
    {
        // Garante que tudo esteja atribuído corretamente no construtor da classe pai.
        parent::__construct($message, $code, $previous);
    }

    /**
     * Representação em string da exceção (opcional, mas boa prática).
     *
     * @return string
     */
    public function __toString()
    {
        return __CLASS__ . ": [{$this->code}]: {$this->message}\n";
    }
}