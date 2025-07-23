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

class EmailChangeMailer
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
            $confirmationUrl = $this->router->generate('app_email_verify_change', [ 
                'token' => $userToken->getToken(),
            ], UrlGeneratorInterface::ABSOLUTE_URL);

            $email = (new TemplatedEmail())
                ->from($this->securitySenderEmail)
                ->to($user->getEmail())
                ->subject('Confirmar alteração de e-mail em ' . $this->appName)
                ->htmlTemplate('security/emails/confirm_email_change.html.twig')
                ->context([
                    'user' => $user,
                    'confirmation_url' => $confirmationUrl,
                ]);
            
            // Adiciona cabeçalhos para tracking e para selecionar o transporte correto
            $email->getHeaders()->add(new TagHeader('change-email'));
            $email->getHeaders()->addTextHeader('X-Transport', 'security');
            $email->getHeaders()->addTextHeader('X-Mailgun-Domain', 'mg.urbyn.com.br');
            
            $this->mailer->send($email);
            
        } catch (\Throwable $e) {
            $this->logger->error('Falha ao enviar e-mail de confirmação de alteração do email principal.', [
                'user_id' => $user->getId(),
                'error' => $e->getMessage(),
                // Se for um erro de transporte, o debug info é muito útil.
                'transport_debug' => $e instanceof TransportExceptionInterface ? $e->getDebug() : 'N/A',
            ]);
            throw $e;
        }
    }
}