<?php

namespace App\Bundles\SupportBundle\Service;

use App\Bundles\SupportBundle\Entity\SupportTicket;
use App\Bundles\SupportBundle\Enum\TicketStatus;

class ChatStateHelper
{
    /**
     * Define o número máximo de mensagens que um utilizador pode enviar
     * antes que o formulário de chat seja bloqueado temporariamente.
     */
    private const MAX_UNANSWERED_MESSAGES = 2;

    /**
     * Gera um array com o estado atual do chat para controlo da UI no frontend.
     *
     * @param SupportTicket $ticket O ticket a ser analisado.
     * @return array Um array com as chaves 'userMessage', 'disableForm' e 'isClosed'.
     */
    public function getChatState(SupportTicket $ticket): array
    {
        // Definimos as nossas condições de estado de forma clara.
        $isClosedOrResolved = in_array($ticket->getStatus(), [TicketStatus::RESOLVED, TicketStatus::CLOSED]);
        
        $isAwaitingAndBlocked = (
            $ticket->getStatus() === TicketStatus::AWAITING_SUPPORT &&
            $ticket->getMessages()->count() >= self::MAX_UNANSWERED_MESSAGES
        );

        // Com base nas condições, definimos a mensagem para o utilizador.
        $userMessage = null;

        if ($isClosedOrResolved) {
            $userMessage = 'Este ticket foi encerrado.';
        } elseif ($isAwaitingAndBlocked) {
            $userMessage = 'Por favor, aguarde um instante.';
        }

        // Retornamos o array final de controle.
        return [
            'userMessage' => $userMessage,
            'disableForm' => $isClosedOrResolved || $isAwaitingAndBlocked,
            'isClosed' => $isClosedOrResolved,
        ];
    }
}