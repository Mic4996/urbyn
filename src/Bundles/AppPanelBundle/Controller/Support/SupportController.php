<?php

namespace App\Bundles\AppPanelBundle\Controller\Support;

use App\Bundles\AppPanelBundle\Builder\Support\ShowTicketChatPageBuilder;
use App\Bundles\AppPanelBundle\Builder\Support\ShowTicketEmailPageBuilder;
use App\Bundles\AppPanelBundle\Builder\Support\SupportIndexPageBuilder;
use App\Bundles\SupportBundle\Entity\SupportTicket;
use App\Bundles\SupportBundle\Enum\TicketClaimSource;
use App\Bundles\SupportBundle\Enum\TicketType;
use App\Bundles\SupportBundle\Service\SupportService;
use App\Support\UI\Toast;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Csrf\CsrfToken;
use Symfony\Component\Security\Csrf\CsrfTokenManagerInterface;
use Symfony\Component\Security\Http\Attribute\IsGranted;

/**
 * Controller para o painel de gestão de tickets de suporte.
 */
#[Route('/support', name: 'support.')]
#[IsGranted('ROLE_ADMIN')]
class SupportController extends AbstractController
{
    /**
     * Rota para a página principal, que lista todos os tickets de suporte.
     */
    #[Route('', name: 'index', methods: ['GET'])]
    public function index(
        SupportIndexPageBuilder $builder,
        Request $request
    ): Response {
        return $builder->build($request);
    }

    /**
     * Rota DEDICADA para visualizar e responder a um ticket de CHAT.
     */
    #[Route('/chat/{id}', name: 'show_chat', requirements: ['id' => '\d+'], methods: ['GET', 'POST'])]
    public function showChat(
        SupportTicket $ticket,
        Request $request,
        ShowTicketChatPageBuilder $builder
    ): Response {
        return $builder->build($request, ['ticket' => $ticket]);
    }

    /**
     * Rota DEDICADA para visualizar o histórico de um ticket de E-MAIL.
     */
    #[Route('/email/{id}', name: 'show_email', requirements: ['id' => '\d+'], methods: ['GET','POST'])]
    public function showEmail(
        SupportTicket $ticket,
        Request $request,
        ShowTicketEmailPageBuilder $builder // Usa o builder que você renomeou
    ): Response {
        return $builder->build($request, ['ticket' => $ticket]);
    }

    /**
     * Rota para fechar um ticket de suporte, com validação CSRF manual.
     */
    #[Route('/{id}/close', name: 'close', methods: ['POST'])]
    public function close(
        Request $request,
        SupportTicket $ticket,
        SupportService $supportService,
        CsrfTokenManagerInterface $csrfTokenManager
    ): Response {
        // Obtém o token enviado no pedido POST.
        $submittedToken = $request->request->get('_token');
        // Cria um objeto CsrfToken com o mesmo ID que usamos no template.
        $csrfToken = new CsrfToken('close'.$ticket->getId(), $submittedToken);
        // Valida o token. Se não for válido, lança uma exceção.
        if (!$csrfTokenManager->isTokenValid($csrfToken)) {
            $this->addFlash(Toast::ERROR, 'Token de segurança inválido. A ação foi cancelada.');
            return $this->redirectToRoute('app_panel.support.show', ['id' => $ticket->getId()]);
        }

        // Se o token for válido, a lógica de negócio é executada.
        $supportService->closeTicket($ticket, $this->getUser());
        $this->addFlash(Toast::SUCCESS, "O Ticket #{$ticket->getId()} foi fechado com sucesso.");

        // Após fechar, redireciona o admin de volta para a lista de tickets.
        return $this->redirectToRoute('app_panel.support.index');
    }

    #[Route('/{id}/claim', name: 'claim', methods: ['POST'])]
    public function claim(
        Request $request,
        SupportTicket $ticket,
        SupportService $supportService
    ): Response {

        $this->denyAccessUnlessGranted('ROLE_ADMIN');
        
        // Validação CSRF para segurança
        $submittedToken = $request->request->get('_token');
        if (!$this->isCsrfTokenValid('claim'.$ticket->getId(), $submittedToken)) {
            $this->addFlash(Toast::ERROR, 'Ação inválida ou expirada.');
            return $this->redirectToRoute('app_panel.support.index');
        }

        try {
            // Chama o mesmo método de serviço, mas com a origem 'PANEL'
            $success = $supportService->claimTicket($ticket, $this->getUser(), TicketClaimSource::PANEL);

            if ($success) {
                $this->addFlash(Toast::SUCCESS, "Você assumiu o Ticket #{$ticket->getId()} com sucesso!");
            } else {
                $this->addFlash(Toast::WARNING, 'Este ticket já foi assumido por outro administrador.');
            }
        }catch(\Throwable $e){
            $this->addFlash(Toast::ERROR, 'Algo deu errado. Não foi possível assumir o ticket.');
        }

        // Redireciona para a página do ticket que acabou de ser assumido
        $routeName = $ticket->getType() === TicketType::CHAT ? 'app_panel.support.show_chat' : 'app_panel.support.show_email';
        return $this->redirectToRoute($routeName, ['id' => $ticket->getId()]);
    }

    /**
     * Rota para reabrir um ticket de suporte fechado.
     */
    #[Route('/{id}/reopen', name: 'reopen', methods: ['POST'])]
    public function reopen(
        Request $request,
        SupportTicket $ticket,
        SupportService $supportService,
        CsrfTokenManagerInterface $csrfTokenManager
    ): Response {
        // Validação CSRF para segurança, exatamente como fizemos para a ação de fechar.
        $submittedToken = $request->request->get('_token');
        $csrfToken = new CsrfToken('reopen'.$ticket->getId(), $submittedToken);

        if (!$csrfTokenManager->isTokenValid($csrfToken)) {
            $this->addFlash(Toast::ERROR, 'Ação inválida ou expirada. Por favor, tente novamente.');
        } else {
            // Delega toda a lógica de negócio para o serviço.
            $supportService->reopenTicket($ticket, $this->getUser());
            $this->addFlash(Toast::SUCCESS, "O Ticket #{$ticket->getId()} foi reaberto com sucesso.");
        }

        // Após a ação, redireciona o admin de volta para a página do ticket.
        // A lógica inteligente aqui verifica o tipo de ticket para ir para a rota correta.
        $routeName = $ticket->getType() === TicketType::CHAT 
            ? 'app_panel.support.show_chat' 
            : 'app_panel.support.show_email';
            
        return $this->redirectToRoute($routeName, ['id' => $ticket->getId()]);
    }
}
