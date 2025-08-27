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
     * Retorna uma classe de cor Tailwind CSS para ser usada no frontend.
     */
    public function getColor(): string
    {
        return match ($this) {
            self::AWAITING_SUPPORT => 'bg-blue-100 dark:bg-blue-800 text-blue-800 dark:text-blue-200',
            self::OPEN => 'bg-indigo-100 dark:bg-indigo-800 text-indigo-800 dark:text-indigo-200',
            self::PENDING_USER_REPLY => 'bg-yellow-100 dark:bg-yellow-800 text-yellow-800 dark:text-yellow-200',
            self::RESOLVED => 'bg-green-100 dark:bg-green-800 text-green-800 dark:text-green-200',
            self::CLOSED => 'bg-gray-100 dark:bg-gray-800 text-gray-800 dark:text-gray-200',
        };
    }
}
