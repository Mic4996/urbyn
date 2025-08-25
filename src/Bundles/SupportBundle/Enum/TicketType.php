<?php

namespace App\Bundles\SupportBundle\Enum;

/**
 * Define a origem ou o tipo de um ticket de suporte.
 */
enum TicketType: string
{
    case CHAT = 'chat'; // Para tickets criados via formulário de chat em tempo real.
    case EMAIL = 'email'; // Para tickets criados via formulário de e-mail.

    /**
     * Retorna a label legível em português para o tipo.
     */
    public function getLabel(): string
    {
        return match ($this) {
            self::CHAT => 'Chat',
            self::EMAIL => 'E-mail',
        };
    }
}