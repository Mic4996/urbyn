<?php

namespace App\Bundles\SupportBundle\Builder;

use App\Builder\Contracts\PageBuilderInterface;
use App\Bundles\SupportBundle\DTO\EmailSupportDTO;
use App\Bundles\SupportBundle\Form\EmailSupportType;
use App\Bundles\SupportBundle\Mailer\TicketCreatedMailer;
use App\Bundles\SupportBundle\Service\SupportService;
use App\Security\Exception\UserNotFoundException;
use App\Support\UI\Toast;
use Psr\Log\LoggerInterface;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\Form\FormFactoryInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Twig\Environment;

class HelpChannelPageBuilder implements PageBuilderInterface
{
    public function __construct(
        private readonly Environment $twig,
        private readonly FormFactoryInterface $formFactory,
        private readonly SupportService $supportService,
        private readonly TicketCreatedMailer $ticketCreatedMailer,
        private readonly Security $security,
        private readonly LoggerInterface $logger,
        private readonly UrlGeneratorInterface $urlGenerator
    ) {}

    public function build(Request $request, array $options = []): Response
    {
        $form = $this->formFactory->create(EmailSupportType::class, new EmailSupportDTO());
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            
            try {
                // Tentamos criar o ticket
                $ticket = $this->supportService->createTicketHelpChannel(
                    $form->getData()
                );
                // Obter usuario do ticket criado
                $user = $ticket->getUser();
                if (!$user) {
                    throw new UserNotFoundException('Usuário não encontrado.  Você precisa ter uma conta registrada com o e-mail informado.');
                }
                // Envia o e-mail de confirmação
                $this->ticketCreatedMailer->send($user, $ticket, "support.index");

                // Se for bem-sucedido, renderiza a página de sucesso.
                return new Response($this->twig->render('@Support/help_channel/success.html.twig'));

            } catch (UserNotFoundException $e) {
                // Se a nossa exceção específica for apanhada...
                // ...adicionamos uma mensagem flash de aviso para o utilizador.
                $request->getSession()->getFlashBag()->add(Toast::WARNING, $e->getMessage());

            } catch (\Throwable $e) {
                // Apanha qualquer outro erro inesperado (ex: falha do banco de dados).
                $this->logger->critical('Erro inesperado ao criar ticket público.', ['error' => $e->getMessage()]);
                $request->getSession()->getFlashBag()->add(Toast::ERROR, 'Ocorreu um erro inesperado. Por favor, tente novamente mais tarde.');
            }
        }elseif ($form->isSubmitted() && !$form->isValid()) {
            $request->getSession()->getFlashBag()->add(Toast::ERROR, 'Por favor, corrija os erros do formulário.');
        }
        
        return new Response($this->twig->render('@Support/help_channel/contact_form.html.twig', [
            'form' => $form->createView(),
        ]));  
    }
}
