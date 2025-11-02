<?php

namespace App\Exception;

use RuntimeException;

/**
 * Exceção lançada quando o estado PKCE (code_verifier) é inválido,
 * ausente ou expirado durante o fluxo OAuth.
 */
class InvalidPkceStateException extends RuntimeException
{
    public function __construct(
        string $message = 'Estado PKCE inválido ou expirado.',
        ?\Throwable $previous = null
    ) {
        parent::__construct($message, 0, $previous);
    }

    /**
     * Cria uma exceção padronizada para "verifier" ausente.
     */
    public static function missingVerifier(string $key): self
    {
        return new self(sprintf('Code_verifier PKCE ausente para a chave "%s".', $key));
    }

    /**
     * Cria uma exceção padronizada para "verifier" expirado.
     */
    public static function expiredVerifier(string $key): self
    {
        return new self(sprintf('Code_verifier PKCE expirado para a chave "%s".', $key));
    }

    /**
     * Cria uma exceção genérica para falha de validação PKCE.
     */
    public static function validationFailed(string $reason): self
    {
        return new self(sprintf('Falha na validação PKCE: %s', $reason));
    }
}
