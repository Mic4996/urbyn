<?php

namespace App\Bundles\SupportBundle\Mailer;

use App\Bundles\SupportBundle\Entity\SupportTicket;
use App\Entity\User;
use Psr\Log\LoggerInterface;
use Symfony\Bridge\Twig\Mime\TemplatedEmail;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;
use Symfony\Component\Mailer\Header\TagHeader;
use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;

class TicketCreatedMailer
{
    public function __construct(
        private UrlGeneratorInterface $router,
        private MailerInterface $mailer,
        private LoggerInterface $logger,
        private string $supportSenderEmail,
        private string $appName
    ) {}

    /**
     * @throws \Throwable Em caso de falha no envio do e-mail.
     */
    public function send(User $user, SupportTicket $ticket, string $routeBack): void
    {
        try {

            $email = (new TemplatedEmail())
                ->from($this->supportSenderEmail)
                ->to($user->getEmail())
                ->subject("Recebemos o seu pedido de suporte [Ticket #{$ticket->getId()}]")
                ->htmlTemplate('@Support/emails/ticket_created.html.twig')
                ->context([
                    'ticket' => $ticket,
                    'routeBack' => $routeBack
                ]);
            
            // Adiciona cabeçalhos para tracking e para selecionar o transporte correto
            $email->getHeaders()->add(new TagHeader('ticket-created'));
            $email->getHeaders()->addTextHeader('X-Transport', 'main');

            $this->mailer->send($email);
            
        } catch (\Throwable $e) {
            $this->logger->error('Falha ao enviar e-mail de criação do ticket.', [
                'user_id' => $user->getId(),
                'error' => $e->getMessage(),
                // Se for um erro de transporte, o debug info é muito útil.
                'transport_debug' => $e instanceof TransportExceptionInterface ? $e->getDebug() : 'N/A',
            ]);
            throw $e;
        }
    }
}