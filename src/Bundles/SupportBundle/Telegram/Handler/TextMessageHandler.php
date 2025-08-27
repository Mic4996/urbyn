<?php

namespace App\Bundles\SupportBundle\Telegram\Handler;

use App\Bundles\SupportBundle\Entity\SupportMessage;
use App\Bundles\SupportBundle\Entity\SupportTicket;
use App\Bundles\SupportBundle\Entity\TicketEvent;
use App\Bundles\SupportBundle\Enum\TicketEventType;
use App\Bundles\SupportBundle\Enum\TicketStatus;
use App\Bundles\SupportBundle\Enum\TicketType;
use App\Bundles\SupportBundle\Mailer\AdminReplyMailer;
use App\Bundles\SupportBundle\Repository\SupportTicketRepository;
use App\Bundles\SupportBundle\Service\ChatStateHelper;
use App\Bundles\SupportBundle\Service\SupportService;
use App\Bundles\SupportBundle\Service\TelegramNotifier;
use App\Bundles\SupportBundle\Service\WebSocketNotifier;
use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Psr\Log\LoggerInterface;
use Twig\Environment;

class TextMessageHandler
{
    public function __construct(
        private readonly SupportTicketRepository $ticketRepository,
        private readonly SupportService $supportService,
        private readonly TelegramNotifier $telegramNotifier,
        private readonly ChatStateHelper $chatStateHelper,
        private readonly WebSocketNotifier $webSocketNotifier,
        private readonly AdminReplyMailer $adminReplyMailer,
        private readonly Environment $twig,
        private readonly LoggerInterface $logger,
        private readonly EntityManagerInterface $em,
    ) {}

    /**
     * Processa uma mensagem de texto recebida de um admin.
     */
    public function handle(array $message): void
    {
        /** @var User $adminUser */
        $adminUser = $message['from']['user_entity'];
        $adminChatId = $message['from']['id'];
        $text = $message['text'];

        // Encontra o primeiro ticket aberto atribuído a este admin.
        $activeTicket = $this->ticketRepository->findOneBy([
            'assignedAdmin' => $adminUser,
            'status' => TicketStatus::OPEN
        ]);

        // Se não for um comando, trata como uma resposta ao ticket ativo.
        if ($activeTicket) {
            // Verifica o TIPO de ticket para decidir o que fazer
            if ($activeTicket->getType() === TicketType::EMAIL) {

                // Se a mensagem for um comando, delega para o handler de comandos
                if (str_starts_with($text, '/')) {
                    $this->handleTicketEmailCommand($text, $activeTicket, $adminUser, $adminChatId);
                    return;
                }

                $success = $this->handleEmailReply($text, $activeTicket, $adminUser);
                $message = $success
                    ? "✅ A sua resposta foi enviada por e-mail para o utilizador. \n Para encerrar clique /resolved"
                    : "❌ Não foi possível enviar sua resposta por e-mail para o utilizador.";

                $this->telegramNotifier->sendMessage($adminChatId, $message);
  
            } else {

                // Se a mensagem for um comando, delega para o handler de comandos
                if (str_starts_with($text, '/')) {
                    $this->handleTicketChatCommand($text, $activeTicket, $adminUser, $adminChatId);
                    return;
                }
                
                // Se for um ticket de CHAT, a lógica é a mesma de antes
                $this->handleReply($text, $activeTicket, $adminUser, $message['message_id']);
                $this->logger->info("Admin {admin} respondeu ao ticket #{ticketId}.", ['admin' => $adminUser->getEmail(), 'ticketId' => $activeTicket->getId()]);
            }
        } else {
            $this->telegramNotifier->sendMessage($adminChatId, "A sua mensagem não foi associada a nenhum ticket. Para responder, primeiro assuma um ticket.");
            $this->logger->info("Admin {admin} enviou uma mensagem de texto sem ter um ticket ativo.", ['admin' => $adminUser->getEmail()]);
        }
    }

    /**
     * Envia a resposta do admin por e-mail para o utilizador.
     */
    private function handleEmailReply(string $text, SupportTicket $ticket, User $adminUser): bool
    {
        try {
            return $this->em->wrapInTransaction(function (EntityManagerInterface $em) use ($text, $ticket, $adminUser) {
                
                // Guarda a resposta do admin como uma nova mensagem no ticket
                $adminMessage = new SupportMessage();
                $adminMessage->setTicket($ticket);
                $adminMessage->setAuthor($adminUser);
                $adminMessage->setContent($text);
                $em->persist($adminMessage);

                // Envia a resposta por e-mail
                $this->adminReplyMailer->send($ticket->getUser(), $ticket, $text);

               /*  // Envia a resposta por e-mail
                $userToNotify = $ticket->getUser();
                $html = $this->twig->render('@Support/emails/admin_reply.html.twig', [
                    'ticket' => $ticket,
                    'replyContent' => $text,
                ]);
                $this->emailService
                    ->from(EmailService::FROM_SUPPORT)
                    ->to($userToNotify->getEmail())
                    ->subject("Re: [Ticket #{$ticket->getId()}] {$ticket->getSubject()}")
                    ->html($html)
                    ->send(); */

                $this->logger->info("Admin {admin} respondeu ao ticket de e-mail #{ticketId}.", ['admin' => $adminUser->getEmail(), 'ticketId' => $ticket->getId()]);

                return true;
            });
        } catch (\Throwable $th) {

            $this->logger->error("Admin {admin} respondeu ao ticket de e-mail #{ticketId}. Mais falhou.", [
                'admin' => $adminUser->getEmail(), 
                'ticketId' => $ticket->getId(),
                'error_message' => $th->getMessage()
            ]);
            return false;
        }
    }

    private function handleTicketEmailCommand(string $text, ?SupportTicket $ticket, User $adminUser, int $adminChatId): void
    {
        if (!$ticket) {
            $this->telegramNotifier->sendMessage($adminChatId, "Você precisa ter um ticket ativo para usar comandos de gestão.");
            return;
        }

        $command = strtolower(explode(' ', $text, 2)[0]);
        switch ($command) {
            case '/resolved':
                $ticket->setStatus(TicketStatus::RESOLVED);
                $this->em->persist($ticket);
                $this->em->flush();
                $this->telegramNotifier->sendMessage($adminChatId, "✅ Ticket de E-mail #{$ticket->getId()} foi marcado como Resolvido.");
                break;

            default:
                $this->telegramNotifier->sendMessage($adminChatId, "Comando '{$command}' não reconhecido. Comandos disponíveis: /resolved");
                return; // Sai da função se o comando não for válido
            }

        $this->logger->info("Admin {admin} executou o comando {command} no ticket #{ticketId}.", ['admin' => $adminUser->getEmail(), 'command' => $command, 'ticketId' => $ticket->getId()]);
    }

    private function handleTicketChatCommand(string $text, ?SupportTicket $ticket, User $adminUser, int $adminChatId): void
    {
        if (!$ticket) {
            $this->telegramNotifier->sendMessage($adminChatId, "Você precisa ter um ticket ativo para usar comandos de gestão.");
            return;
        }

        $command = strtolower(explode(' ', $text, 2)[0]);
        $isClosingCommand = false;

        switch ($command) {
            case '/resolved':
                $ticket->setStatus(TicketStatus::RESOLVED);
                $this->sendExitMessages($ticket, $adminUser);
                $this->telegramNotifier->sendMessage($adminChatId, "✅ Ticket #{$ticket->getId()} foi marcado como Resolvido.");
                $isClosingCommand = true;
                break;

            case '/close':
                $ticket->setStatus(TicketStatus::CLOSED);
                $this->sendExitMessages($ticket, $adminUser);
                $this->telegramNotifier->sendMessage($adminChatId, "🔒 Ticket #{$ticket->getId()} foi fechado permanentemente.");
                $isClosingCommand = true;
                break;
            
            default:
                $this->telegramNotifier->sendMessage($adminChatId, "Comando '{$command}' não reconhecido. Comandos disponíveis: /resolved, /close.");
                return; // Sai da função se o comando não for válido
        }
        
        // Se for um comando de encerramento, executa a limpeza.
        if ($isClosingCommand) {
            $this->supportService->cleanupTicketData($ticket);
        }
        
        $chatState = $this->chatStateHelper->getChatState($ticket);

        $event = new TicketEvent();
        $event->setTicket($ticket);
        $event->setEventType(TicketEventType::STATUS_CHANGED);
        $event->setPayload($chatState);
        $this->em->persist($event);
        $this->em->flush();
        
        $this->webSocketNotifier->notifyTicketStateChange($ticket->getId(), $chatState);

        $this->logger->info("Admin {admin} executou o comando {command} no ticket #{ticketId}.", ['admin' => $adminUser->getEmail(), 'command' => $command, 'ticketId' => $ticket->getId()]);
    }

    private function handleReply(string $text, SupportTicket $ticket, User $adminUser, int $telegramMessageId): void
    {
        $newMessage = new SupportMessage();
        $newMessage->setTicket($ticket);
        $newMessage->setAuthor($adminUser);
        $newMessage->setContent($text);
        $newMessage->setTelegramMessageId($telegramMessageId);

        $this->em->persist($newMessage);
        $this->em->flush(); // O listener irá notificar o WebSocket
    }
    
    private function sendExitMessages(SupportTicket $ticket, User $adminUser): void
    {
        $exitMessage = (new SupportMessage())
            ->setTicket($ticket)
            ->setAuthor($adminUser)
            ->setContent("Vou encerrar esta conversa por agora, mas estamos sempre por aqui se precisar de mais alguma coisa.");
        
        $this->em->persist($exitMessage);
        // O flush será chamado no final da execução do comando.
    }
}
