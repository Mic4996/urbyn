<?php

namespace App\Mailer\Security;

use App\Entity\User;
use App\Entity\UserToken;
use Psr\Log\LoggerInterface;
use Symfony\Bridge\Twig\Mime\TemplatedEmail;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;
use Symfony\Component\Mailer\Header\TagHeader;
use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;

class PasswordResetMailer
{
    public function __construct(
        private UrlGeneratorInterface $router,
        private MailerInterface $mailer,
        private LoggerInterface $logger,
        private string $securitySenderEmail,
        private string $appName
    ) {}

    /**
     * @throws \Throwable Em caso de falha no envio do e-mail.
     */
    public function send(User $user, UserToken $userToken): void
    {
        try {
            $resetUrl = $this->router->generate('security.create_new_password', [ 
                'token' => $userToken->getToken(),
            ], UrlGeneratorInterface::ABSOLUTE_URL);

            $email = (new TemplatedEmail())
                ->from($this->securitySenderEmail)
                ->to($user->getEmail())
                ->subject('Instruções para redefinir sua senha no ' . $this->appName)
                ->htmlTemplate('security/emails/forgot_password.html.twig')
                ->context([
                    'user' => $user,
                    'reset_url' => $resetUrl,
                ]);
            
            // Adiciona cabeçalhos para tracking e para selecionar o transporte correto
            $email->getHeaders()->add(new TagHeader('forgot-password'));
            $email->getHeaders()->addTextHeader('X-Transport', 'security');
            $email->getHeaders()->addTextHeader('X-Mailgun-Domain', 'mg.urbyn.com.br');

            $this->mailer->send($email);
            
        } catch (\Throwable $e) {
            $this->logger->error('Falha ao enviar e-mail de redefinição de senha.', [
                'user_id' => $user->getId(),
                'error' => $e->getMessage(),
                // Se for um erro de transporte, o debug info é muito útil.
                'transport_debug' => $e instanceof TransportExceptionInterface ? $e->getDebug() : 'N/A',
            ]);
            throw $e;
        }
    }
}