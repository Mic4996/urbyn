<?php

namespace App\Bundles\SupportBundle\Enum;

/**
 * Define a origem da ação de "assumir" um ticket.
 */
enum TicketClaimSource: string
{
    case TELEGRAM = 'telegram'; // Assumido através de um botão no Telegram.
    case PANEL = 'panel';       // Assumido através do painel de administração web.

    /**
     * Retorna a label legível.
     */
    public function getLabel(): string
    {
        return match ($this) {
            self::TELEGRAM => 'Telegram',
            self::PANEL => 'Painel',
        };
    }
}