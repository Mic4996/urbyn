<?php
// src/Security/Exception/SocialAuthenticationOnlyException.php

namespace App\Security\Exception;

/**
 * Lançada quando uma tentativa de reset de senha é feita para um usuário
 * que só possui métodos de autenticação social (ex: Google) e não tem uma senha nativa.
 */
class SocialAuthenticationOnlyException extends \LogicException
{
    // Podemos manter o construtor padrão ou criar um customizado se quisermos.
    // Para este caso, uma mensagem padrão é suficiente.
    public function __construct(
        string $message = 'Este usuário não possui uma senha nativa para ser redefinida.',
        int $code = 0,
        ?\Throwable $previous = null
    ) {
        parent::__construct($message, $code, $previous);
    }
}