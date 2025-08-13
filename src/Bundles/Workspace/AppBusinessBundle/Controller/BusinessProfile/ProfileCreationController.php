<?php

namespace App\Bundles\Workspace\AppBusinessBundle\Controller\BusinessProfile;

use App\Bundles\Workspace\Service\WorkspaceProfileResolverRegistry;
use App\Bundles\Workspace\AppBusinessBundle\Form\BusinessProfileFormType;
use App\Bundles\Workspace\AppBusinessBundle\Service\BusinessProfile\SetupService;
use App\Exception\UserFacingException;
use App\Support\UI\Toast;
use App\Entity\User;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Psr\Log\LoggerInterface; 
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;

#[IsGranted('ROLE_USER')]
class ProfileCreationController extends AbstractController
{
    public function __construct(
        private readonly WorkspaceProfileResolverRegistry $workspaceProfileResolverRegistry,
        private readonly SetupService $setupService,
        private readonly LoggerInterface $logger
    ) {}

    #[Route("/create", name: "profile_create_wizard_start", methods: ["GET", "POST"])]
    public function create(Request $request): Response
    {
        // Verifica se o usuário já tem um perfil comercial
        try {
            $existingProfile = $this->workspaceProfileResolverRegistry->resolveForCurrentUser();
            if ($existingProfile) {
                $this->addFlash(Toast::INFO, "Você já possui um perfil comercial. Redirecionando para o seu dashboard.");
                return $this->redirectToRoute('app_business.profile');
            }
        } catch (\App\Bundles\Workspace\AppBusinessBundle\Exception\CommercialAccountNotFoundException $e) {
            // Captura a exceção específica e continua para a criação.
            // Outras exceções (genéricas) serão tratadas pelo sistema de exceções global.
            $this->logger->info(sprintf('Nenhum perfil comercial encontrado para o usuário %d. Prosseguindo para a criação.', $this->getUser()->getId()));
        }

        // Criação e manipulação do formulário
        $form = $this->createForm(BusinessProfileFormType::class);
        $form->handleRequest($request);
    
        if ($form->isSubmitted() && $form->isValid()) {
            try {
                /** @var User $user */
                $user = $this->getUser();
                $this->setupService->create($form, $user);
                $this->addFlash(Toast::SUCCESS, "Perfil de negócio criado com sucesso!");
                
                // Sucesso: Redireciona para o dashboard do perfil comercial
                return $this->redirectToRoute('app_business.profile');
            } catch (UserFacingException $e) {
                $this->addFlash(Toast::ERROR, $e->getMessage());
            } catch (\Throwable $th) {
                $this->addFlash(Toast::ERROR, "Algo deu errado, não foi possível criar o perfil de negócio.");
                $this->logger->error("Erro inesperado na criação do perfil comercial.", ['exception' => $th]);
            }
        }
    
        // Renderiza o template com o formulário.
        return $this->render('@AppBusiness/business_profile/create_wizard.html.twig', [
            'form' => $form->createView(),
            'pageTitle' => 'Criar perfil de negócio',
        ]);
    }
}
