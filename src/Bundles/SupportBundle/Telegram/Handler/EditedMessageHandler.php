<?php

namespace App\Bundles\SupportBundle\Telegram\Handler;

use App\Bundles\SupportBundle\Entity\SupportMessage;
use App\Bundles\SupportBundle\Entity\TicketEvent;
use App\Bundles\SupportBundle\Enum\TicketEventType;
use App\Bundles\SupportBundle\Service\TelegramNotifier;
use App\Bundles\SupportBundle\Service\WebSocketNotifier;
use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Psr\Log\LoggerInterface;

class EditedMessageHandler
{
    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly WebSocketNotifier $webSocketNotifier,
        private readonly TelegramNotifier $telegramNotifier,
        private readonly LoggerInterface $logger
    ) {}

    /**
     * Processa o evento 'edited_message' do Telegram.
     * Procura por comandos como /delete
     */
    public function handle(array $editedMessage): void
    {
        /** @var User $adminUser */
        $adminUser = $editedMessage['from']['user_entity'];
        $adminChatId = $editedMessage['from']['id'];
        $telegramMessageId = $editedMessage['message_id'];
        $commandText = trim($editedMessage['text']);

        // Procura a mensagem que o admin originalmente enviou (e que agora está a editar)
        $messageEntity = $this->em->getRepository(SupportMessage::class)->findOneBy([
            'telegramMessageId' => $telegramMessageId,
            'author' => $adminUser
        ]);

        if (!$messageEntity) {
            $this->logger->warning("Comando de edição ignorado: a mensagem original (ID Telegram: {msgId}) não foi encontrada na base de dados para o admin {admin}.", [
                'msgId' => $telegramMessageId,
                'admin' => $adminUser->getEmail(),
            ]);
            // Opcional: enviar uma mensagem de erro para o admin no Telegram
            // $this->telegramNotifier->sendMessage($adminChatId, "Não foi possível encontrar a mensagem original para aplicar o comando.");
            return;
        }

        $ticket = $messageEntity->getTicket();
        $entityMessageId = $messageEntity->getId();
        $ticketId = $ticket->getId();
        // LÓGICA PARA O COMANDO /delete
        if ($commandText === '/delete') {
            $this->em->remove($messageEntity);

            $event = new TicketEvent();
            $event->setTicket($ticket);
            $event->setEventType(TicketEventType::MESSAGE_DELETED);
            $event->setPayload([
                "telegramMessageId" => $telegramMessageId,
                "entityMessageId" => $entityMessageId
            ]);
            
            $this->em->persist($event);
            $this->em->flush();

            $this->webSocketNotifier->notifyDeleteMessage($ticketId, $entityMessageId);
            // Chama o método para apagar a mensagem no Telegram
            $this->telegramNotifier->deleteMessage($adminChatId, $telegramMessageId);
            $this->logger->info("Admin {admin} apagou a mensagem #{entityId} do ticket #{ticketId}.", ['admin' => $adminUser->getEmail(), 'entityId' => $entityMessageId, 'ticketId' => $ticketId]);
            return;
        }else{
            
            $messageEntity->setContent($commandText);
            $messageEntity->setIsContentEdited(true);
            
            $this->em->persist($messageEntity);

            $event = new TicketEvent();
            $event->setTicket($ticket);
            $event->setEventType(TicketEventType::MESSAGE_EDITED);
            $event->setPayload([
                "telegramMessageId" => $telegramMessageId,
                "entityMessageId" => $entityMessageId,
                "content" => $commandText
            ]);
            $this->em->persist($event);
            $this->em->flush();
            
            $this->webSocketNotifier->notifyEditMessage($ticketId, $entityMessageId, $commandText);
            $this->logger->info("Admin {admin} editou a mensagem #{entityId} do ticket #{ticketId}.", ['admin' => $adminUser->getEmail(), 'entityId' => $entityMessageId, 'ticketId' => $ticketId]);
        }
    }
}
