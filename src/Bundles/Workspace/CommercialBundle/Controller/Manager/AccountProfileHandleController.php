<?php

namespace App\Bundles\Workspace\CommercialBundle\Controller\Manager;

use App\Bundles\Workspace\CommercialBundle\Form\ProfileHandleFormType;
use App\Bundles\Workspace\CommercialBundle\Service\BusinessProfile\CommercialHandleService;
use App\Bundles\Workspace\Contracts\WorkspaceProfileInterface;
use App\Exception\UserFacingException;
use App\Support\UI\Toast;
use Psr\Log\LoggerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/handle', name: 'handle.')]
#[IsGranted('COMMERCIAL_ACCOUNT_ACCESS')]
class AccountProfileHandleController extends AbstractController
{
    public function __construct(
        private readonly CommercialHandleService $handleService,
        private readonly LoggerInterface $logger
    ) {}

    /**
     * Exibe a página de gerenciamento do handle.
     */
    #[Route(name: "index", methods: ["GET"])]
    public function index(WorkspaceProfileInterface $profile, Request $request): Response
    {
        $form = $this->createForm(ProfileHandleFormType::class, $profile);

        $lastHandle = $this->handleService->getLastHandleByProfile($profile);
        $result = $this->handleService->getPaginatedHistory($profile, $request);

        return $this->render('@WorkspaceCommercial/profile_handle.html.twig', [
            'form' => $form->createView(),
            'lastHandle' => $lastHandle,
            'history' => $result['history'],
            'pagination' => $result['pagination'],
        ]);
    }
    
    /**
     * Processa a submissão do formulário para atualizar o handle.
     */
    #[Route("/update", name: "update", methods: ["POST"])]
    public function update(WorkspaceProfileInterface $profile, Request $request): Response
    {
        $form = $this->createForm(ProfileHandleFormType::class, $profile);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            try {
                $this->handleService->update($form, $profile);
                $this->addFlash(Toast::SUCCESS, "Alterações salvas com sucesso.");
            } catch(UserFacingException $ufe) {
                $this->addFlash(Toast::INFO, $ufe->getMessage());
            } catch (\Throwable $e) {
                $this->logger->error('Erro ao salvar handle.', ['exception' => $e->getMessage()]);
                $this->addFlash(Toast::ERROR, "Algo deu errado, não foi possível salvar as alterações.");
            }
        } elseif ($form->isSubmitted() && !$form->isValid()) {
             $errors = $form->getErrors(true);
             $firstError = $errors->current();
             $errorMessage = $firstError ? $firstError->getMessage() : 'O formulário contém erros.';
             $this->addFlash(Toast::ERROR, $errorMessage);
             $this->logger->error('Formulário de handle inválido.', ['errors' => $errors]);
        }

        return $this->redirectToRoute('commercial_manager.handle.index', [
            'workspace_profile_id' => $profile->getId()
        ]);
    }
    
}
