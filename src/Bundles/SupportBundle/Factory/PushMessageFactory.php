<?php

namespace App\Bundles\SupportBundle\Factory;

use App\Bundles\SupportBundle\Entity\SupportMessage;
use App\Bundles\SupportBundle\Entity\SupportTicket;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use WebPush\Action;
use WebPush\Message;

/**
 * Constrói objetos de Message para as Notificações Push.
 * Centraliza toda a lógica de conteúdo, estilo e ações das notificações.
 */
class PushMessageFactory
{
    public function __construct(
        private readonly UrlGeneratorInterface $urlGenerator,
        private readonly string $appDomain
    ) {}

    /**
     * Cria a mensagem para uma nova resposta num ticket de suporte.
     */
    public function createForUserNewTicketReply(SupportTicket $ticket, SupportMessage $message): Message
    {
        // alterar em breve
        $route = $ticket->getPriority() === 'app_user.profile'; // TicketPriority::HIGH ? 'workspace.support.show' : 'user.support.show';
        $url = $this->urlGenerator->generate(
            $route, 
            ['id' => $ticket->getId()], 
            UrlGeneratorInterface::ABSOLUTE_URL
        );

        $messageText = sprintf(
            "Nova Resposta de %s no Ticket #%d",
            $message->getAuthor()->getFirstName() ?? 'Suporte',
            $ticket->getId()
        );
        
        $bodyText = substr($message->getContent(), 0, 100) . '...';

        // Construímos a mensagem base com o conteúdo específico
        $pushMessage = Message::create($messageText, $bodyText)
            ->withData(['url' => $url])
            ->addAction(Action::create('reply', 'Ver Resposta')); // Botão de ação na notificação
        
        // Adicionamos as opções genéricas (ícones, etc.)
        return $this->addDefaultOptions($pushMessage);
    }

    /**
     * Cria a mensagem para uma nova resposta num ticket do usuario.
     */
    public function createForAdminNewTicketReply(SupportTicket $ticket, SupportMessage $message): Message
    {
        $url = $this->urlGenerator->generate(
            /* 'app_panel.support.show_chat' */'app_user.profile', 
            ['id' => $ticket->getId()], 
            UrlGeneratorInterface::ABSOLUTE_URL
        );

        $messageText = sprintf(
            "Nova Resposta de %s no Ticket #%d",
            $message->getAuthor()->getFirstName() ?? 'Usuario',
            $ticket->getId()
        );
        
        $bodyText = substr($message->getContent(), 0, 100) . '...';

        // Construímos a mensagem base com o conteúdo específico
        $pushMessage = Message::create($messageText, $bodyText)
            ->withData(['url' => $url])
            ->addAction(Action::create('reply', 'Ver Resposta')); // Botão de ação na notificação
        
        // Adicionamos as opções genéricas (ícones, etc.)
        return $this->addDefaultOptions($pushMessage);
    }

    /**
     * Adiciona opções padrão (ícone, badge, vibração) a qualquer mensagem.
     * Método privado para reutilização interna.
     */
    private function addDefaultOptions(Message $message): Message
    {
        return $message
            ->vibrate(200, 100, 200) // Padrão de vibração
            ->withIcon($this->appDomain . '/assets/app-icons/notification/brand-512x512.png')
            ->withBadge($this->appDomain . '/assets/app-icons/notification/brand-192x192.png')
            ->withLang('pt-BR')
            ->withTimestamp(time());
    }
}
