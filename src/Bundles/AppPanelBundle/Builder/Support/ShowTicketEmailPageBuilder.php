<?php

namespace App\Bundles\AppPanelBundle\Builder\Support;

use App\Builder\Contracts\PageBuilderInterface;
use App\Bundles\SupportBundle\Entity\SupportMessage;
use App\Bundles\SupportBundle\Entity\SupportTicket;
use App\Bundles\SupportBundle\Form\SupportMessageType;
use App\Bundles\SupportBundle\Service\SupportService;
use App\Security\CSP\Policy;
use App\Support\UI\Toast;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\Form\FormFactoryInterface;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Twig\Environment;

class ShowTicketEmailPageBuilder implements PageBuilderInterface
{
    public function __construct(
        private readonly Environment $twig,
        private readonly FormFactoryInterface $formFactory,
        private readonly Security $security,
        private readonly SupportService $supportService,
        private readonly UrlGeneratorInterface $urlGenerator
    ) {}

    public function build(Request $request, array $options = []): Response
    {
        /** @var SupportTicket $ticket */
        $ticket = $options['ticket'];

        // Verifica se já não está atribuído para evitar condições de corrida
        if ($ticket->getAssignedAdmin() === null) {
            $request->getSession()->getFlashBag()->add(Toast::ERROR, 'Não e possivel visualizar um ticket sem antes assumi-lo.');
            // Redireciona para a mesma página para evitar reenvio do formulário
            return new RedirectResponse($this->urlGenerator->generate('app_panel.support.index'));
        }
        
        $adminUser = $this->security->getUser();

        $message = new SupportMessage();
        $form = $this->formFactory->create(SupportMessageType::class, $message);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            // Delega a lógica de negócio para o serviço
            $this->supportService->addAdminReplyToTicket($ticket, $message, $adminUser);

            $request->getSession()->getFlashBag()->add(Toast::SUCCESS, 'A sua resposta foi enviada com sucesso.');
            
            // Redireciona para a mesma página para evitar reenvio do formulário
            return new RedirectResponse($this->urlGenerator->generate('app_panel.support.show_email', ['id' => $ticket->getId()]));
        }

        $response = new Response($this->twig->render('@AppPanel/support/email_ticket.html.twig', [
            'ticket' => $ticket,
            'form' => $form->createView(),
        ]));
        
        // Adicionar o cabeçalho CSP
        $response->headers->set(Policy::POLICIES_KEY, Policy::CSP_ALLOW_INLINE);

        return $response;

    }
}
