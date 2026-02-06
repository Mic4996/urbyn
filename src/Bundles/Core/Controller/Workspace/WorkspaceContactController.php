<?php

namespace App\Bundles\Core\Controller\Workspace;

use App\Bundles\Core\Controller\Workspace\Trait\WorkspaceGuards;
use App\Bundles\Core\Service\Workspace\WorkspaceUrlResolver;
use App\Bundles\Core\Form\Workspace\ContactFormType;
use App\Bundles\Core\Service\Workspace\ContactService;
use App\Exception\UserFacingException;
use App\Provider\SubscriptionProvider;
use App\Provider\WorkspaceProfileProvider;
use App\Security\Voter\WorkspaceVoter;
use App\Support\UI\Toast;
use Psr\Log\LoggerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route(path: '/workspace-contact', name: 'workspace_contact.')]
#[IsGranted(WorkspaceVoter::ACCESS)]
class WorkspaceContactController extends AbstractController
{
    use WorkspaceGuards;

    public function __construct(
        private readonly SubscriptionProvider $subProvider,
        private readonly WorkspaceProfileProvider $wsProvider,
        private readonly WorkspaceUrlResolver $urlResolver,
        private readonly ContactService $contactService,
        private readonly LoggerInterface $logger
    ) {}

    #[Route('/update', name: 'update', methods: ['POST'])]
    public function update(Request $request): Response
    {
        $profile = $this->workspace($this->wsProvider, $this->subProvider);
        $returnUrl = $this->urlResolver->resolveRoute("contact.index");

        $form = $this->createForm(ContactFormType::class, $profile->getContact());
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            try {
                $this->contactService->saveContact($form, $profile);
                $this->addFlash(Toast::SUCCESS, "Dados de contato salvos com sucesso.");
            } catch (UserFacingException $ufe) {
                $this->addFlash(Toast::ERROR, $ufe->getMessage());
            } catch (\Throwable $e) {
                $this->logger->error('Erro no contato: ' . $e->getMessage());
                $this->addFlash(Toast::ERROR, "Erro inesperado ao atualizar contatos.");
            }
        } elseif ($form->isSubmitted()) {
            $errors = $form->getErrors(true);
            $this->addFlash(Toast::ERROR, $errors->current()?->getMessage() ?? 'Erro no formulário.');
        }

        return $this->redirect($returnUrl);
    }
}