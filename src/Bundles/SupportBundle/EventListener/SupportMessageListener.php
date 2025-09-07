<?php

namespace App\Bundles\SupportBundle\EventListener;

use App\Bundles\SupportBundle\Entity\SupportMessage;
use App\Bundles\SupportBundle\Entity\SupportTicket;
use App\Bundles\SupportBundle\Entity\TicketEvent;
use App\Bundles\SupportBundle\Enum\TicketEventType;
use App\Bundles\SupportBundle\Enum\TicketStatus;
use App\Bundles\SupportBundle\Enum\TicketType;
use App\Bundles\SupportBundle\Service\PushNotificationService;
use App\Bundles\SupportBundle\Service\TelegramNotifier;
use App\Bundles\SupportBundle\Service\UserPresenceService;
use App\Bundles\SupportBundle\Service\WebSocketNotifier;
use App\Entity\User;
use Doctrine\Bundle\DoctrineBundle\Attribute\AsEntityListener;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Events;
use Psr\Log\LoggerInterface;

#[AsEntityListener(event: Events::postPersist, entity: SupportMessage::class)]
class SupportMessageListener
{
    
    public function __construct(
        private readonly TelegramNotifier $telegramNotifier,
        private readonly WebSocketNotifier $webSocketNotifier,
        private readonly EntityManagerInterface $em,
        private readonly PushNotificationService $pushNotificationService,
        private readonly UserPresenceService $presenceService,
        private readonly LoggerInterface $logger,
        private readonly string $telegramSupportGroupId
    ) {}

    public function __invoke(SupportMessage $message): void
    {
        $ticket = $message->getTicket();
        if($ticket === null){
            return;
        }

        switch($ticket->getType()) {
            case TicketType::CHAT:
                $this->handleTicketChat(
                    $ticket, $message
                );
                break;
            case TicketType::EMAIL:
                $this->notifyGroupForNewEmailTicket($ticket, $message);
                break;
            default:
              return;
        }
    }

    private function handleTicketChat(SupportTicket $ticket, SupportMessage $message): void 
    {

        $payload = $this->notifyWebSocketClients($message);
        $this->logMessageEvent($message, $payload);

        $messageAuthor = $message->getAuthor();
        $ticketCreator = $ticket->getUser();

        // Quando o admin responde
        if($messageAuthor === $ticket->getAssignedAdmin()) {
            $this->handleAdminReply($ticket, $message);
            $this->logger->error("O adm respondeu ao chat.", ['ticket_id' => $ticket->getId()]);
            return;
        }
        /* if ($ticketCreator && $this->getUserTelegramChatId($ticketCreator) !== null || $messageAuthor && $this->getUserTelegramChatId($messageAuthor) !== null) {
            $this->handleAdminReply($ticket, $message);
            $this->logger->error("O adm respondeu ao chat.", ['ticket_id' => $ticket->getId()]);
            return;
        } */
        // Quando o usuario responde
        else if($messageAuthor->getId() === $ticketCreator->getId()) {
            if($ticket->getStatus() === TicketStatus::OPEN) {
                $this->handleUserReply($ticket, $message);
            }
        }

        if ($ticket->getAssignedAdmin()) {
            // Ticket já tem um admin responsável -> Enviar Mensagem Direta (DM).
            $admin = $ticket->getAssignedAdmin();
            $adminTelegramChatId = $this->getUserTelegramChatId($admin);
            if ($adminTelegramChatId !== null) {
                $text = sprintf(
                    "%s\n\n`ticket_id:%d`",
                    $message->getContent(),
                    $ticket->getId()
                );
                $this->telegramNotifier->sendMessage($adminTelegramChatId, $text);
            }
        } else {

            if ($ticket->getStatus() === TicketStatus::AWAITING_SUPPORT && $ticket->getMessages()->count() > 0) {
                if($this->updateGroupForNewMessageChatTicket($ticket, $ticketCreator->getEmail(), $message->getContent())){
                    return;
                }
            }

            // Ticket NÃO TEM admin responsável -> Notificar o grupo de alertas.
            $this->notifyGroupForNewChatTicket($ticket, $ticketCreator->getEmail(), $message->getContent());
        }
    }

    private function updateGroupForNewMessageChatTicket(SupportTicket $ticket, string $ticketCreatorEmail, string $messageContent): bool 
    {
        // Atualizar Ticket
        $messageId = $ticket->getTelegramNotificationId();
        if($messageId) {

            $newContent = "";
            foreach($ticket->getMessages() as $lastMessage) {
                $newContent .= $lastMessage->getContent() . "\n";
            }

            $newContent .= $messageContent;

            /* $text = sprintf(
                "➕ *Nova mensagem no Ticket: #%d*\n\n*De*: %s\n*Assunto*: %s\n\n---\n%s",
                $ticket->getId(),
                $ticketCreatorEmail,
                $ticket->getSubject(),
                $newContent
            ); */

            // Tipo de ticket
            $typeText = $ticket->getType() === TicketType::CHAT ? 'Chat' : 'E-mail';
            //$typeIcon = $ticket->getType() === TicketType::CHAT ? '💬' : '📧';
            // Prepara os dados do cabeçalho, escapando o conteúdo dinâmico
            $headerText = sprintf(
                "🚨 *Nova mensagem no Ticket de ".$typeText.": #%d*\n\n" .
                "👤 *De:* %s\n" .
                "🏷️ *Assunto:* %s\n" .
                "✨ *Prioridade:* %s\n\n" .
                "--- *Mensagens* ---\n\n %s",
                $ticket->getId(),
                $ticketCreatorEmail,
                $ticket->getSubject(),
                $ticket->getPriority()->getLabel(),
                $newContent
            );

            $keyboard = [[
                'text' => '✅ Assumir este Ticket',
                'callback_data' => 'claim_ticket_' . $ticket->getId()
            ]];

            $this->telegramNotifier->editMessage($this->telegramSupportGroupId, $messageId, $headerText, [$keyboard]);
            return true;
        }

        return false;
    }

    /**
     * Notifica o grupo do Telegram sobre um novo ticket de CHAT que precisa de ser assumido.
     */
    private function notifyGroupForNewChatTicket(SupportTicket $ticket, string $ticketCreatorEmail, string $messageContent): void
    {

        // Tipo de ticket
        $typeText = $ticket->getType() === TicketType::CHAT ? 'Chat' : 'E-mail';
        //$typeIcon = $ticket->getType() === TicketType::CHAT ? '💬' : '📧';
        // Prepara os dados do cabeçalho, escapando o conteúdo dinâmico
        $headerText = sprintf(
            "🚨 *Novo Ticket de ".$typeText." Aberto: #%d*\n\n" .
            "👤 *De:* %s\n" .
            "🏷️ *Assunto:* %s\n" .
            "✨ *Prioridade:* %s\n\n" .
            "--- *Mensagens* ---\n\n %s",
            $ticket->getId(),
            $ticketCreatorEmail,
            $ticket->getSubject(),
            $ticket->getPriority()->getLabel(),
            $messageContent
        );

        $keyboard = [[
            'text' => '✅ Assumir este Ticket',
            'callback_data' => 'claim_ticket_' . $ticket->getId()
        ]];
        
        $response = $this->telegramNotifier->sendMessageWithButtons($this->telegramSupportGroupId, $headerText, [$keyboard]);
        
        if (isset($response['ok'], $response['result']['message_id']) && $response['ok']) {
            $ticket->setTelegramNotificationId($response['result']['message_id']);
            $this->em->flush();
        }
    }

    /**
     * Lida com uma resposta de um administrador, enviando uma notificação push se necessário.
     */
    private function handleAdminReply(SupportTicket $ticket, SupportMessage $message): void
    {
        // Se o utilizador estiver ativo no chat, o WebSocket já fez o seu trabalho.
        if ($this->presenceService->isUserActiveInTicket($ticket)) {
            $this->logger->info("Notificação Push ignorada: utilizador está ativo no ticket #{id}", ['id' => $ticket->getId()]);
            return;
        }

        // Se estiver inativo, envia a notificação push.
        $this->logger->info("Utilizador do ticket #{id} está inativo. A enviar notificação push.", ['id' => $ticket->getId()]);
        $this->pushNotificationService->sendUserNotificationForNewMessage($ticket, $message);
    }

    /**
     * Lida com uma resposta de um usuario, enviando uma notificação push se necessário.
     */
    private function handleUserReply(SupportTicket $ticket, SupportMessage $message): void
    {
        if (!$ticket->getAssignedAdmin()) {
            return;
        }

        // Se o admin estiver ativo no chat, o WebSocket já fez o seu trabalho.
        if ($this->presenceService->isAdminActiveInTicket($ticket)) {
            $this->logger->info("Notificação Push ignorada: admin está ativo no ticket #{id}", ['id' => $ticket->getId()]);
            return;
        }

        // Se estiver inativo, envia a notificação push.
        $this->logger->info("Admin do ticket #{id} está inativo. A enviar notificação push.", ['id' => $ticket->getId()]);
        $this->pushNotificationService->sendAdminNotificationForNewMessage($ticket, $message);
    }

    /**
     * Notifica todos os clientes conectados ao chat via WebSocket.
     */
    private function notifyWebSocketClients(SupportMessage $message): array
    {
        $messageAuthor = $message->getAuthor();
        $messageData = [
            'id'        => $message->getId(),
            'telegramMessageId' => $message->getTelegramMessageId(),
            'content'   => $message->getContent(),
            'author'    => [
                'name'       => $messageAuthor->getFirstName() ?? $messageAuthor->getEmail(),
                'identifier' => $messageAuthor->getEmail(),
            ],
            'createdAt' => $message->getCreatedAt()->format('H:i a'),
        ];

        $this->webSocketNotifier->notifyNewMessage($message->getTicket()->getId(), $messageData);

        return $messageData;
    }

    /**
     * Regista o evento de criação de mensagem para o sistema de polling.
     */
    private function logMessageEvent(SupportMessage $message, array $payload): void
    {
        $event = (new TicketEvent())
            ->setTicket($message->getTicket())
            ->setEventType(TicketEventType::MESSAGE_CREATED)
            ->setPayload($payload);
        
        $this->em->persist($event);
        $this->em->flush();
    }

    /**
     * Notifica o grupo do Telegram sobre um novo ticket de E-MAIL que precisa de ser respondido.
     * Esta versão inclui a prioridade e tem logs mais claros.
     */
    private function notifyGroupForNewEmailTicket(SupportTicket $ticket, SupportMessage $message): void
    {
        // Esta função só deve ser chamada para mensagens de utilizadores em tickets de e-mail.
        $messageAuthor = $message->getAuthor();
        if (in_array('ROLE_ADMIN', $messageAuthor->getRoles())) {
            $this->logger->info(
                'Notificação de grupo para o ticket de e-mail #{id} ignorada: o autor é um administrador.', 
                ['id' => $ticket->getId()]
            );
            return;
        }

        $ticketCreator = $ticket->getUser();
        $priority = $ticket->getPriority();

        // A mensagem agora inclui a prioridade com um ícone.
        $text = sprintf(
            "📧 *Novo Ticket de E-mail: #%d*\n\n" .
            "👤 *De:* %s\n" .
            "🏷️ *Assunto:* %s\n" .
            "✨ *Prioridade:* %s\n\n" .
            "---\n" .
            "_%s_",
            $ticket->getId(),
            $ticketCreator->getEmail(),
            $ticket->getSubject(),
            $priority->getLabel(), // Obtém a label da prioridade (ex: "Normal", "Alta")
            $message->getContent()
        );
        
        // O seu teclado de ações continua o mesmo
        $keyboard = [[
            'text' => '✍️ Responder a este E-mail',
            'callback_data' => 'claim_email_ticket_' . $ticket->getId()
        ]];
        
        $response = $this->telegramNotifier->sendMessageWithButtons($this->telegramSupportGroupId, $text, [$keyboard]);
        if($response['ok']) {
            $message_id = $response['result']['message_id'];
            $ticket->setTelegramNotificationId($message_id);
            $this->em->persist($ticket);
            $this->em->flush();
        }

        $this->logger->info(
            'Notificação de novo ticket de e-mail enviada para o grupo do Telegram.', 
            [
                'ticket_id' => $ticket->getId(),
                'user_email' => $ticketCreator->getEmail(),
                'telegramMessageId' => $response['result']['message_id']
            ]
        );
    }

    private function getUserTelegramChatId(?User $user): ?string {

        if(null === $user){
            return null;
        }

        foreach($user->getExternalIds() as $externalId){

            if($externalId->getProvider() === 'telegram_chat' && $externalId->getIdentifier() !== null){
                return $externalId->getIdentifier();
            }
        }

        return null;
    }
}