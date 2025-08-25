<?php

namespace App\Bundles\SupportBundle\Enum;

/**
 * Define os possíveis status de um ticket de suporte.
 */
enum TicketStatus: string
{
    case AWAITING_SUPPORT = 'awaiting_support'; // NOVO: Na fila, esperando por um admin.
    case OPEN = 'open';                         // Mantido: Agora significa "Em atendimento por um admin".
    case PENDING_USER_REPLY = 'pending_user_reply'; // Será usado quando um admin responde.
    case RESOLVED = 'resolved';
    case CLOSED = 'closed';

    /**
     * Retorna a label legível em português para o status.
     */
    public function getLabel(): string
    {
        return match ($this) {
            self::AWAITING_SUPPORT => 'Aguardando Atendimento',
            self::OPEN => 'Em Atendimento',
            self::PENDING_USER_REPLY => 'Aguardando Resposta do Utilizador',
            self::RESOLVED => 'Resolvido',
            self::CLOSED => 'Fechado',
        };
    }

    /**
     * Retorna uma classe de cor Bootstrap para ser usada no frontend.
     */
    public function getColor(): string
    {
        return match ($this) {
            self::AWAITING_SUPPORT => 'info',    // Azul claro, indicando que está na fila.
            self::OPEN => 'primary',              // Azul, indicando trabalho ativo.
            self::PENDING_USER_REPLY => 'warning', // Amarelo, indicando que a bola está com o utilizador.
            self::RESOLVED => 'success',              // Verde
            self::CLOSED => 'secondary',             // Cinza
        };
    }
}
