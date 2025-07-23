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

class EmailVerificationMailer
{
    public function __construct(
        private UrlGeneratorInterface $router,
        private MailerInterface $mailer,
        private LoggerInterface $logger,
        private string $securitySenderEmail,
        private string $appName
    ) {}

    /**
     * Envia o e-mail de verificação para um novo usuário.
     *
     * @throws \Throwable Em caso de falha no envio do e-mail.
     */
    public function send(User $user, UserToken $userToken): void
    {
        try {
            // Gera a URL correta para a rota de verificação de e-mail
            $confirmationUrl = $this->router->generate('app_email_verify', [ 
                'token' => $userToken->getToken(),
            ], UrlGeneratorInterface::ABSOLUTE_URL);

            $email = (new TemplatedEmail())
                ->from($this->securitySenderEmail)
                ->to($user->getEmail())
                // Atualiza o assunto para dar as boas-vindas
                ->subject('Bem-vindo! Confirme seu e-mail no ' . $this->appName)
                // Aponta para o template de verificação correto
                ->htmlTemplate('security/emails/verification_email.html.twig')
                ->context([
                    'user' => $user,
                    'confirmation_url' => $confirmationUrl,
                ]);
            
            // Atualiza os cabeçalhos para refletir a nova finalidade
            $email->getHeaders()->add(new TagHeader('email-verification'));
            $email->getHeaders()->addTextHeader('X-Transport', 'security');
            $email->getHeaders()->addTextHeader('X-Mailgun-Domain', 'mg.urbyn.com.br');
            
            $this->mailer->send($email);
            
        } catch (\Throwable $e) {
            // Atualiza a mensagem de log para ser mais específica
            $this->logger->error('Falha ao enviar e-mail de verificação de conta.', [
                'user_id' => $user->getId(),
                'error' => $e->getMessage(),
                'transport_debug' => $e instanceof TransportExceptionInterface ? $e->getDebug() : 'N/A',
            ]);
            
            throw $e;
        }
    }
}