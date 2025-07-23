<?php
// src/Service/Security/PasswordChangedNotifier.php

namespace App\Service\Security;

use App\Entity\User;
use Psr\Log\LoggerInterface;
use Symfony\Bridge\Twig\Mime\TemplatedEmail;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;
use Symfony\Component\Mailer\Header\TagHeader;
use Symfony\Component\Mailer\MailerInterface;

class PasswordChangedNotifier
{
    public function __construct(
        private MailerInterface $mailer,
        private LoggerInterface $logger,
        private string $securitySenderEmail,
        private string $appName
    ) {}

    /**
     * Envia um e-mail de notificação de que a senha foi alterada.
     * @throws \Throwable
     */
    public function send(User $user): void
    {
        try {
            $email = (new TemplatedEmail())
                ->from($this->securitySenderEmail)
                ->to($user->getEmail())
                ->subject('Sua senha no ' . $this->appName . ' foi alterada')
                ->htmlTemplate('security/emails/password_changed.html.twig')
                ->context([
                    'user' => $user,
                ]);

            // Adiciona cabeçalhos para tracking e para o transporte 'security'
            $email->getHeaders()->add(new TagHeader('password-changed'));
            $email->getHeaders()->addTextHeader('X-Transport', 'security');
            $email->getHeaders()->addTextHeader('X-Mailgun-Domain', 'mg.urbyn.com.br');

            $this->mailer->send($email);

        } catch (\Throwable $e) {
            $this->logger->error('Falha ao enviar e-mail de confirmação de alteração de senha.', [
                'user_id' => $user->getId(),
                'error' => $e->getMessage(),
                'transport_debug' => $e instanceof TransportExceptionInterface ? $e->getDebug() : 'N/A',
            ]);

            // Relança a exceção para que a camada superior saiba da falha.
            throw $e;
        }
    }
}