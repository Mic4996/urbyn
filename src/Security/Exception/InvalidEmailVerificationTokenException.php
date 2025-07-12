<?php
// src/Security/Exception/InvalidEmailVerificationTokenException.php

namespace App\Security\Exception;

/**
 * Lançada quando um token de verificação de e-mail é inválido,
 * seja por não existir, estar ausente ou ter expirado.
 */
class InvalidEmailVerificationTokenException extends \LogicException
{
    // Você pode deixar a classe vazia.
    // O importante é o nome dela, que será usado no bloco try...catch.
    // Opcionalmente, você pode adicionar um construtor para mensagens customizadas se precisar.
    public function __construct(
        string $message = 'O link de verificação é inválido ou expirou.',
        int $code = 0,
        ?\Throwable $previous = null
    ) {
        parent::__construct($message, $code, $previous);
    }
}