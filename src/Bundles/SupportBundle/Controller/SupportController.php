<?php

namespace App\Bundles\SupportBundle\Controller;

use App\Bundles\SupportBundle\Builder\HelpChannelPageBuilder;
use App\Bundles\SupportBundle\DTO\EmailSupportDTO;
use App\Bundles\SupportBundle\Entity\SupportMessage;
use App\Bundles\SupportBundle\Entity\SupportTicket;
use App\Bundles\SupportBundle\Enum\TicketPriority;
use App\Bundles\SupportBundle\Enum\TicketType;
use App\Bundles\SupportBundle\Form\EmailSupportType;
use App\Bundles\SupportBundle\Form\SupportMessageType;
use App\Bundles\SupportBundle\Form\SupportTicketType;
use App\Bundles\SupportBundle\Mailer\TicketCreatedMailer;
use App\Bundles\SupportBundle\Service\ChatStateHelper;
use App\Bundles\SupportBundle\Service\SupportService;
use App\Support\UI\Toast;
use Imagine\Exception\NotFoundException;
use Psr\Log\LoggerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/support')]
class SupportController extends AbstractController
{

    public function __construct(
        private readonly SupportService $supportService,
        private readonly ChatStateHelper $chatStateHelper,
        private readonly TicketCreatedMailer $ticketCreatedMailer,
        private readonly LoggerInterface $logger
    ) {}

    #[Route(name: 'index', methods: ['GET', 'POST'])]
    public function index(Request $request, HelpChannelPageBuilder $builder): Response
    {
        // Verificar se o utilizador está logado.
        $user = $this->getUser();
        if ($user) {
            // Adiciona uma mensagem flash amigável para explicar o redirecionamento.
            $this->addFlash(
                Toast::INFO,
                'Percebemos que você já está logado. Redirecionamos você para a sua área de suporte.'
            );

            return $this->redirectToRoute('support.my_tickets');
        }
        
        return $builder->build($request);
    }

    #[Route("/my-tickets", name: 'my_tickets', methods: ['GET'])]
    public function myTickets(Request $request): Response
    {
        // Verificar se o utilizador está logado.
        if (!$this->isGranted('IS_AUTHENTICATED_FULLY')) {
            return $this->redirectToRoute('support.index');
        }

        // Obter usuario
        $user = $this->getUser();
        if (!$user) {
            $this->addFlash(Toast::ERROR, 'Usuário não encontrado. Por favor, faça login novamente.');
            return $this->redirectToRoute('support.index');
        }

        // Reutilizamos o mesmo método de serviço! A lógica de negócio é a mesma.
        $data = $this->supportService->getPaginatedTicketsForUser($user, $request, TicketPriority::NORMAL);

        // Renderiza um novo template, específico para esta secção.
        return $this->render('@Support/user/index.html.twig', [
            'tickets' => $data['tickets'],
            'pagination' => $data['pagination'],
            // Valores para o macro de widget de chat
            'ticket' => null,
            'chatState' => null,
            'form' => null
        ]);
    }

    #[Route('/new-chat', name: 'new_chat', methods: ['GET'])]
    public function newChatForm(): Response
    {
        if ($redirect = $this->redirectIfActiveTicketExists()) {
            return $redirect;
        }

        $form = $this->createForm(SupportTicketType::class, new SupportTicket());

        return $this->render('@Support/user/new_chat.html.twig', [
            'form' => $form,
        ]);
    }

    #[Route('/create-chat', name: 'create_chat', methods: ['POST'])]
    public function storeChat(Request $request): Response
    {
        $ticket = new SupportTicket();
        $form = $this->createForm(SupportTicketType::class, $ticket)->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            try {
                $this->supportService->createTicket($ticket, $this->getUser(), TicketPriority::NORMAL);

                $this->addFlash(Toast::SUCCESS, 'Ticket criado com sucesso!');
                return $this->redirectToRoute('support.show_chat', ['id' => $ticket->getId()]);
            } catch (\Throwable $e) {
                $this->logger->error('Falha ao criar ticket: '.$e->getMessage());
                $this->addFlash(Toast::ERROR, 'Erro inesperado ao criar o ticket. Tente novamente.');
            }
        } elseif ($form->isSubmitted()) {
            $this->handleInvalidForm($form);
        }

        return $this->redirectToRoute('support.new_chat');
    }
    
    #[Route('/chat/{id}', name: 'show_chat', methods: ['GET'])]
    public function showChat(SupportTicket $ticket, Request $request): Response
    {
        try {

            if ($ticket->getUser() !== $this->getUser() || $ticket->getType() === TicketType::EMAIL) {
                throw $this->createNotFoundException('Ticket não encontrado.');
            }

            // A lógica do formulário e do estado do chat continua aqui.
            $message = new SupportMessage();
            $form = $this->createForm(SupportMessageType::class, $message);

            $user = $this->getUser();
            $chatState = $this->chatStateHelper->getChatState($ticket);

            // Reutilizamos o mesmo método de serviço! A lógica de negócio é a mesma.
            $data = $this->supportService->getPaginatedTicketsForUser($user, $request, TicketPriority::NORMAL);

            // Renderiza um novo template, específico para esta secção.
            return $this->render('@Support/user/index.html.twig', [
                'tickets' => $data['tickets'],
                'pagination' => $data['pagination'],
                // Valores para o macro de widget de chat
                'ticket' => $ticket,
                'form' => $form,
                'chatState' => $chatState,
            ]);
        } catch (NotFoundException) {
            return $this->handleNotFound();
        }
    }

    #[Route('/new-email', name: 'new_email', methods: ['GET'])]
    public function newEmailForm(): Response
    {
        if ($redirect = $this->redirectIfActiveTicketExists()) {
            return $redirect;
        }

        $dto = new EmailSupportDTO();
        $dto->email = $this->getUser()->getEmail();

        $form = $this->createForm(EmailSupportType::class, $dto);

        return $this->render('@Support/user/new_email.html.twig', [
            'form' => $form,
        ]);
    }

    #[Route('/create-email', name: 'create_email', methods: ['POST'])]
    public function storeEmail(Request $request): Response
    {
        if ($redirect = $this->redirectIfActiveTicketExists()) {
            return $redirect;
        }

        $dto = new EmailSupportDTO();
        $dto->email = $this->getUser()->getEmail();

        $form = $this->createForm(EmailSupportType::class, $dto)->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            try {
                $ticket = $this->supportService->createTicketFromEmailForm(
                    $dto,
                    $this->getUser(),
                    TicketPriority::NORMAL
                );

                $this->ticketCreatedMailer->send($this->getUser(), $ticket, 'support.my_tickets');

                $this->addFlash(Toast::SUCCESS, 'Seu pedido de suporte foi enviado! Em breve receberá uma resposta.');
                return $this->redirectToRoute('support.my_tickets');
            } catch (\Throwable $e) {
                $this->logger->error($e->getMessage(), ['trace' => $e->getTraceAsString()]);
                $this->addFlash(Toast::ERROR, 'Ocorreu um erro inesperado ao enviar o pedido.');
            }
        } elseif ($form->isSubmitted() && !$form->isValid()) {
            $this->handleInvalidForm($form);
        }

        return $this->redirectToRoute('support.new_email');
    }

    #[Route('/email/{id}', name: 'show_email', methods: ['GET'])]
    public function showEmail(SupportTicket $ticket): Response
    {
        try {
            if ($ticket->getUser() !== $this->getUser() || $ticket->getType() === TicketType::CHAT) {
                throw $this->createNotFoundException('Ticket não encontrado.');
            }

            return $this->render('@Support/user/show_email.html.twig', [
                'ticket' => $ticket,
                'messages' => $ticket->getMessages(),
            ]);
        } catch (NotFoundException) {
            return $this->handleNotFound();
        }
    }

    // --------------------
    // Helpers
    // --------------------

    private function handleInvalidForm($form): void
    {
        $error = $form->getErrors(true)->current();
        $this->addFlash(Toast::ERROR, $error ? $error->getMessage() : 'Corrija os erros do formulário para continuar.');
    }

    private function handleNotFound(): Response
    {   
        $this->addFlash(Toast::ERROR, 'O ticket solicitado não existe.');
        return $this->redirectToRoute('support.my_tickets');
    }

    private function redirectIfActiveTicketExists(): ?Response
    {
        $user = $this->getUser();
        if ($this->supportService->hasActiveTicket($user, TicketPriority::NORMAL)) {
            $this->addFlash(Toast::WARNING, 'Você já tem um ticket aberto. Aguarde a resolução antes de criar um novo.');
            return $this->redirectToRoute('support.my_tickets');
        }
        return null;
    }
}
