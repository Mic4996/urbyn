<?php

namespace App\Bundles\SupportBundle\Controller;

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
use App\Bundles\Workspace\Contracts\WorkspaceProfileInterface;
use App\Bundles\Workspace\Service\WorkspaceProfileResolverRegistry;
use App\Security\Voter\PremiumSupportVoter;
use App\Support\UI\Toast;
use DateTime;
use Imagine\Exception\NotFoundException;
use Psr\Log\LoggerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Security\Core\Exception\AccessDeniedException;

#[Route('/subscription/feature/premium-support', name: 'premium')]
class PremiumSupportController extends AbstractController
{
    private ?WorkspaceProfileInterface $workspaceProfile = null;

    public function __construct(
        private readonly WorkspaceProfileResolverRegistry $workspaceProfileResolverRegistry,
        private readonly SupportService $supportService,
        private readonly TicketCreatedMailer $ticketCreatedMailer,
        private readonly ChatStateHelper $chatStateHelper,
        private readonly LoggerInterface $logger
    ) {
        $this->workspaceProfile = $workspaceProfileResolverRegistry->resolveForCurrentUser();
    }

    #[Route(name: '_index')]
    public function tickets(Request $request): Response
    {
        try {
            $this->denyAccessUnlessGranted(PremiumSupportVoter::ACCESS);

            $user = $this->workspaceProfile->getUser();
            $workspaceRoute = $this->workspaceProfileResolverRegistry->getWorkspaceRoute();

            $data = $this->supportService->getPaginatedTicketsForUser($user, $request, TicketPriority::HIGH);

            return $this->render('@Support/premium/index.html.twig', [
                'tickets' => $data['tickets'],
                'pagination' => $data['pagination'],
                'workspaceRoute' => $workspaceRoute,
            ]);
        } catch (AccessDeniedException) {
            return $this->handleAccessDenied();
        }
    }

    #[Route('/chat/{id}', name: '_show_chat', methods: ['GET'])]
    public function showChat(SupportTicket $ticket, Request $request): Response
    {
        try {
            $this->denyAccessUnlessGranted(PremiumSupportVoter::ACCESS);

            $user = $this->workspaceProfile->getUser();
            $workspaceRoute = $this->workspaceProfileResolverRegistry->getWorkspaceRoute();

            $data = $this->supportService->getPaginatedTicketsForUser($user, $request, TicketPriority::HIGH);

            if ($ticket->getUser() !== $this->workspaceProfile->getUser() || $ticket->getType() === TicketType::EMAIL) {
                throw $this->createNotFoundException('Ticket não encontrado.');
            }

            // A lógica do formulário e do estado do chat continua aqui.
            $message = new SupportMessage();
            $form = $this->createForm(SupportMessageType::class, $message);

            $chatState = $this->chatStateHelper->getChatState($ticket);
            return $this->render('@Support/premium/index.html.twig', [
                'tickets' => $data['tickets'],
                'pagination' => $data['pagination'],
                'workspaceRoute' => $workspaceRoute,
                'ticket' => $ticket,
                'form' => $form,
                'chatState' => $chatState,
                'messages' => $ticket->getMessages(),
            ]);

           /*  return $this->render('@Support/premium/show_chat.html.twig', [
                'ticket' => $ticket,
                'form' => $form,
                'chatState' => $chatState,
                'messages' => $ticket->getMessages(),
            ]); */
        } catch (AccessDeniedException) {
            return $this->handleAccessDenied();
        } catch (NotFoundException) {
            return $this->handleNotFound();
        }
    }



    #[Route('/new-chat', name: '_new_chat', methods: ['GET'])]
    public function newChatForm(): Response
    {
        try {
            $this->denyAccessUnlessGranted(PremiumSupportVoter::ACCESS);
            if ($redirect = $this->redirectIfActiveTicketExists()) {
                return $redirect;
            }

            $form = $this->createForm(SupportTicketType::class, new SupportTicket());

            return $this->render('@Support/premium/new_chat.html.twig', [
                'form' => $form,
            ]);
        } catch (AccessDeniedException) {
            return $this->handleAccessDenied();
        }
    }

    #[Route('/create-chat', name: '_create_chat', methods: ['POST'])]
    public function storeChat(Request $request): Response
    {
        try {
            $this->denyAccessUnlessGranted(PremiumSupportVoter::ACCESS);

            $ticket = new SupportTicket();
            $form = $this->createForm(SupportTicketType::class, $ticket)->handleRequest($request);

            if ($form->isSubmitted() && $form->isValid()) {
                try {
                    $this->supportService->createTicket($ticket, $this->workspaceProfile->getUser(), TicketPriority::HIGH);

                    $this->addFlash(Toast::SUCCESS, 'Ticket criado com sucesso!');
                    return $this->redirectToRoute('support.premium_show_chat', ['id' => $ticket->getId()]);
                } catch (\Throwable $e) {
                    $this->logger->error('Falha ao criar ticket: '.$e->getMessage());
                    $this->addFlash(Toast::ERROR, 'Erro inesperado ao criar o ticket. Tente novamente.');
                }
            } elseif ($form->isSubmitted()) {
                $this->handleInvalidForm($form);
            }

            return $this->redirectToRoute('support.premium_new_chat');
        } catch (AccessDeniedException) {
            return $this->handleAccessDenied();
        }
    }

/*     #[Route('/chat/{id}', name: '_show_chat', methods: ['GET'])]
    public function showChat(SupportTicket $ticket): Response
    {
        try {
            $this->denyAccessUnlessGranted(PremiumSupportVoter::ACCESS);

            if ($ticket->getUser() !== $this->workspaceProfile->getUser() || $ticket->getType() === TicketType::EMAIL) {
                throw $this->createNotFoundException('Ticket não encontrado.');
            }

            // A lógica do formulário e do estado do chat continua aqui.
            $message = new SupportMessage();
            $form = $this->createForm(SupportMessageType::class, $message);
            // Nota: a lógica de `handleRequest` e persistência foi movida para o controller AJAX.
            // Este builder agora só precisa de criar a view do formulário.

            $chatState = $this->chatStateHelper->getChatState($ticket);
            return $this->render('@Support/premium/show_chat.html.twig', [
                'ticket' => $ticket,
                'form' => $form,
                'chatState' => $chatState,
                'messages' => $ticket->getMessages(),
            ]);
        } catch (AccessDeniedException) {
            return $this->handleAccessDenied();
        } catch (NotFoundException) {
            return $this->handleNotFound();
        }
    } */

    #[Route('/new-email', name: '_new_email', methods: ['GET'])]
    public function newEmailForm(): Response
    {
        try {
            $this->denyAccessUnlessGranted(PremiumSupportVoter::ACCESS);
            if ($redirect = $this->redirectIfActiveTicketExists()) {
                return $redirect;
            }

            $dto = new EmailSupportDTO();
            $dto->email = $this->workspaceProfile->getUser()->getEmail();

            $form = $this->createForm(EmailSupportType::class, $dto);

            return $this->render('@Support/premium/new_email.html.twig', [
                'form' => $form,
            ]);
        } catch (AccessDeniedException) {
            return $this->handleAccessDenied();
        }
    }

    #[Route('/create-email', name: '_create_email', methods: ['POST'])]
    public function storeEmail(Request $request): Response
    {
        try {
            $this->denyAccessUnlessGranted(PremiumSupportVoter::ACCESS);
            if ($redirect = $this->redirectIfActiveTicketExists()) {
                return $redirect;
            }
            
            $dto = new EmailSupportDTO();
            $dto->email = $this->workspaceProfile->getUser()->getEmail();

            $form = $this->createForm(EmailSupportType::class, $dto)->handleRequest($request);

            if ($form->isSubmitted() && $form->isValid()) {
                try {
                    $ticket = $this->supportService->createTicketFromEmailForm(
                        $dto,
                        $this->workspaceProfile->getUser(),
                        TicketPriority::HIGH
                    );

                    $this->ticketCreatedMailer->send($this->workspaceProfile->getUser(), $ticket, 'support.premium_index');

                    $this->addFlash(Toast::SUCCESS, 'Seu pedido de suporte foi enviado! Em breve receberá uma resposta.');
                    return $this->redirectToRoute('support.premium_index');
                } catch (\Throwable $e) {
                    $this->logger->error($e->getMessage(), ['trace' => $e->getTraceAsString()]);
                    $this->addFlash(Toast::ERROR, 'Ocorreu um erro inesperado ao enviar o pedido.');
                }
            } elseif ($form->isSubmitted() && !$form->isValid()) {
                $this->handleInvalidForm($form);
            }

            return $this->redirectToRoute('support.premium_new_email');
        } catch (AccessDeniedException) {
            return $this->handleAccessDenied();
        }
    }

    // Exibir email
    #[Route('/email/{id}', name: '_show_email', methods: ['GET'])]
    public function showEmail(SupportTicket $ticket): Response
    {
        try {
            $this->denyAccessUnlessGranted(PremiumSupportVoter::ACCESS);

            if ($ticket->getUser() !== $this->workspaceProfile->getUser() || $ticket->getType() === TicketType::CHAT) {
                throw $this->createNotFoundException('Ticket não encontrado.');
            }

            return $this->render('@Support/premium/show_email.html.twig', [
                'ticket' => $ticket,
                'messages' => $ticket->getMessages(),
            ]);
        } catch (AccessDeniedException) {
            return $this->handleAccessDenied();
        } catch (NotFoundException) {
            return $this->handleNotFound();
        }
    }

    // --------------------
    // Helpers
    // --------------------

    private function handleAccessDenied(): Response
    {
        $this->addFlash(Toast::INFO, 'Recurso de suporte premium não disponível para o seu plano.');
        return $this->redirectToRoute('app_user.subscription');
    }

    private function handleInvalidForm($form): void
    {
        $error = $form->getErrors(true)->current();
        $this->addFlash(Toast::ERROR, $error ? $error->getMessage() : 'Corrija os erros do formulário para continuar.');
    }

    private function handleNotFound(): Response
    {   
        $this->addFlash(Toast::ERROR, 'O ticket solicitado não existe.');
        return $this->redirectToRoute('support.premium_index');
    }

    private function redirectIfActiveTicketExists(): ?Response
    {
        $user = $this->workspaceProfile->getUser();
        if ($this->supportService->hasActiveTicket($user, TicketPriority::HIGH)) {
            $this->addFlash(Toast::WARNING, 'Você já tem um ticket aberto. Aguarde a resolução antes de criar um novo.');
            return $this->redirectToRoute('support.premium_index');
        }
        return null;
    }
}
