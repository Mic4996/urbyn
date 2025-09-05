<?php

namespace App\Bundles\SupportBundle\Service;

use App\Bundles\SupportBundle\Entity\SupportMessage;
use App\Bundles\SupportBundle\Entity\SupportTicket;
use App\Bundles\SupportBundle\Factory\PushMessageFactory;
use App\Entity\PushSubscription;
use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Psr\Log\LoggerInterface;
use WebPush\Exception\WebPushException;
use WebPush\Message;
use WebPush\Notification;
use WebPush\WebPush;

/**
 * Serviço responsável por ENVIAR notificações push.
 * A construção das mensagens é delegada para a PushMessageFactory.
 */
class PushNotificationService
{
    public function __construct(
        private readonly PushMessageFactory $messageFactory,
        private readonly WebPush $webPush,
        private readonly EntityManagerInterface $em,
        private readonly LoggerInterface $logger
    ) {}

    /**
     * Notifica o utilizador sobre uma nova resposta num ticket.
     */
    public function sendUserNotificationForNewMessage(SupportTicket $ticket, SupportMessage $message): void
    {
        // Usa a fábrica para criar o objeto Message completo.
        $pushMessage = $this->messageFactory->createForUserNewTicketReply($ticket, $message);
        
        // Envia a mensagem para o dono do ticket.
        $this->send($ticket->getUser(), $pushMessage);
    }

    /**
     * Envia uma notificação para o administrador responsável por um ticket
     * quando um utilizador envia uma nova mensagem.
     */
    public function sendAdminNotificationForNewMessage(SupportTicket $ticket, SupportMessage $message): void
    {
        // Obtém o admin responsável pelo ticket. Se não houver, não faz nada.
        $adminToNotify = $ticket->getAssignedAdmin();
        if (!$adminToNotify) {
            return;
        }

        // Usa a fábrica para criar o objeto Message completo.
        $pushMessage = $this->messageFactory->createForAdminNewTicketReply($ticket, $message);
        
        // Envia a mensagem para o dono do ticket.
        $this->send($adminToNotify, $pushMessage);

    }

    /**
     * Método principal e genérico para enviar qualquer notificação push.
     */
    private function send(User $user, Message $message): void
    {
        $subscriptions = $this->em->getRepository(PushSubscription::class)->findBy(['user' => $user]);

        if (empty($subscriptions)) {
            return;
        }

        $notification = Notification::create()
            ->withPayload($message->toString());

        $expiredSubscriptions = [];

        foreach ($subscriptions as $subscription) {
            try {
                $this->webPush->send($notification, $subscription);
            } catch (WebPushException $e) {
                $this->logger->error("Falha ao enviar notificação push.", ['error' => $e->getMessage()]);
                /* $report = $e->getReport() ?? null;
                if ($report && $report->isSubscriptionExpired()) {
                    $expiredSubscriptions[] = $subscription;
                } */
            }
        }
        
        if (!empty($expiredSubscriptions)) {
            foreach ($expiredSubscriptions as $sub) {
                $this->em->remove($sub);
            }
            $this->em->flush();
            $this->logger->info(count($expiredSubscriptions) . " subscrição(ões) expirada(s) foram removidas.");
        }
    }
}
