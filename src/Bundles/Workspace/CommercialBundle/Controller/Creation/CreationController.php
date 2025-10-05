<?php

namespace App\Bundles\Workspace\CommercialBundle\Controller\Creation;

use App\Bundles\Workspace\CommercialBundle\Form\BusinessProfileFormType;
use App\Bundles\Workspace\CommercialBundle\Service\BusinessProfile\SetupService;
use App\Exception\UserFacingException;
use App\Support\UI\Toast;
use App\Entity\User;
use App\Provider\WorkspaceProfileProvider;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Psr\Log\LoggerInterface; 
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;

class CreationController extends AbstractController
{
    public function __construct(
        private readonly WorkspaceProfileProvider $workspaceProfileProvider,
        private readonly SetupService $setupService,
        private readonly LoggerInterface $logger
    ) {}
    
    #[Route("/create", name: "profile_create_wizard_start", methods: ["GET", "POST"])]
    public function create(Request $request): Response
    {
        $existingProfile = $this->workspaceProfileProvider->getProfile();
        if ($existingProfile) {
            $this->addFlash(Toast::INFO, "Você já possui um perfil comercial. Redirecionando para o seu dashboard.");
            return $this->redirectToRoute('commercial_manager.profile.index', [
                'workspace_profile_id' => $existingProfile->getId()
            ]);
        }

        // Criação e manipulação do formulário
        $form = $this->createForm(BusinessProfileFormType::class);
        $form->handleRequest($request);
    
        if ($form->isSubmitted() && $form->isValid()) {
            try {
                /** @var User $user */
                $user = $this->getUser();
                $commercialAccount = $this->setupService->create($form, $user);
                $this->addFlash(Toast::SUCCESS, "Perfil de negócio criado com sucesso!");
                
                // Sucesso: Redireciona para o dashboard do perfil comercial
                return $this->redirectToRoute('commercial_manager.profile.index', [
                    'workspace_profile_id' => $commercialAccount->getId()
                ]);
            } catch (UserFacingException $e) {
                $this->addFlash(Toast::ERROR, $e->getMessage());
            } catch (\Throwable $th) {
                $this->addFlash(Toast::ERROR, "Algo deu errado, não foi possível criar o perfil de negócio.");
                $this->logger->error("Erro inesperado na criação do perfil comercial.", ['exception' => $th]);
            }
        }else if ($form->isSubmitted() && !$form->isValid()) {
            $this->addFlash(Toast::ERROR, "Por favor, corrija os erros no formulário.");
        }
    
        // Renderiza o template com o formulário.
        return $this->render('@WorkspaceCommercial/creation/create_wizard.html.twig', [
            'form' => $form->createView(),
            'pageTitle' => 'Criar perfil de negócio',
        ]);
    }
}
