<?php

namespace App\Enum;

enum UserEmailStatus: string
{
    /**
     * O e-mail ainda não foi confirmado pelo usuário.
     * Aplica-se tanto para novos registros quanto para trocas de e-mail.
     */
    case UNCONFIRMED = 'unconfirmed';

    /**
     * O e-mail foi verificado com sucesso pelo usuário.
     */
    case CONFIRMED = 'confirmed';

    /**
     * Opcional: A verificação falhou ou o e-mail se mostrou inválido (ex: bounced).
     */
    case FAILED = 'failed';
}