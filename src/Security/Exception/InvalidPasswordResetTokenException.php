<?php
// src/Security/Exception/InvalidPasswordResetTokenException.php

namespace App\Security\Exception;

/**
 * Lançada quando um token de redefinição de senha é inválido,
 * seja por não existir, estar ausente ou ter expirado.
 */
class InvalidPasswordResetTokenException extends \LogicException
{
    public static function missing(): self
    {
        return new self('O link de redefinição de senha parece estar quebrado. O token não foi encontrado.');
    }

    public static function notFound(): self
    {
        return new self('Não foi possível validar o token fornecido. Por favor, solicite um novo link de redefinição de senha.');
    }

    public static function expired(): self
    {
        return new self('O token para redefinição de senha expirou. Por favor, solicite um novo link.');
    }
}