<?php

namespace App\Bundles\SupportBundle\Enum;

/**
 * Define os níveis de prioridade de um ticket de suporte.
 */
enum TicketPriority: string
{
    case NORMAL = 'normal';
    case HIGH = 'high';

    /**
     * Retorna a label legível em português para a prioridade.
     */
    public function getLabel(): string
    {
        return match ($this) {
            self::NORMAL => 'Normal',
            self::HIGH => 'Alta',
        };
    }

    /**
     * Retorna uma classe de cor Bootstrap para ser usada no frontend.
     */
    public function getColor(): string
    {
        return match ($this) {
            self::NORMAL => 'dark', // Preto/Cinza escuro
            self::HIGH => 'danger', // Vermelho
        };
    }
}