<?php

namespace App\Bundles\SupportBundle\Telegram\Handler;

use App\Bundles\SupportBundle\Entity\SupportTicket;
use App\Bundles\SupportBundle\Enum\TicketClaimSource;
use App\Bundles\SupportBundle\Service\ChatStateHelper;
use App\Bundles\SupportBundle\Service\SupportService;
use App\Bundles\SupportBundle\Service\TelegramNotifier;
use App\Bundles\SupportBundle\Service\WebSocketNotifier;
use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Psr\Log\LoggerInterface;

class CallbackQueryHandler
{
    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly TelegramNotifier $telegramNotifier,
        private readonly ChatStateHelper $chatStateHelper,
        private readonly WebSocketNotifier $webSocketNotifier,
        private readonly SupportService $supportService,
        private readonly LoggerInterface $logger
    ) {}

    public function handle(array $callbackQuery): void
    {
        /** @var User $adminUser */
        $adminUser = $callbackQuery['from']['user_entity'];
        $data = $callbackQuery['data'];
        // Lógica para os tickets de chat
        if (str_starts_with($data, 'claim_ticket_')) {
            $ticketId = (int) str_replace('claim_ticket_', '', $callbackQuery['data']);
            /** @var SupportTicket|null $ticket */
            $ticket = $this->em->getRepository(SupportTicket::class)->find($ticketId);
            if($ticket) {

                // Prepara o contexto específico do Telegram para passar para o serviço
                $telegramContext = [
                    'callback_query_id' => $callbackQuery['id'],
                    'group_chat_id' => $callbackQuery['message']['chat']['id'],
                    'original_text' => $callbackQuery['message']['text'],
                    'message_id' => $callbackQuery['message']['message_id']
                ];

                $this->supportService->claimTicket($ticket, $adminUser, TicketClaimSource::TELEGRAM, $telegramContext);

                $chatState = $this->chatStateHelper->getChatState($ticket);
                $this->webSocketNotifier->notifyTicketStateChange($ticket->getId(), $chatState);
            }
            return;
        }

        if (str_starts_with($data, 'claim_email_ticket_')) {
            $ticketId = (int) str_replace('claim_email_ticket_', '', $callbackQuery['data']);
            /** @var SupportTicket|null $ticket */
            $ticket = $this->em->getRepository(SupportTicket::class)->find($ticketId);

            if ($ticket) {
                // Prepara o contexto específico do Telegram para passar para o serviço
                $telegramContext = [
                    'callback_query_id' => $callbackQuery['id'],
                    'group_chat_id' => $callbackQuery['message']['chat']['id'],
                    'original_text' => $callbackQuery['message']['text'],
                    'message_id' => $callbackQuery['message']['message_id']
                ];

                // Chama o serviço central com a origem correta
                $this->supportService->claimTicket($ticket, $adminUser, TicketClaimSource::TELEGRAM, $telegramContext);
            }
            return;
        }
    }
}
