<?php

namespace App\Bundles\Workspace\Commercial\Controller\Manager;

use App\Bundles\Core\Controller\Workspace\Trait\WorkspaceGuards;
use App\Bundles\Workspace\Commercial\Form\ProfileFormType;
use App\Bundles\Workspace\Commercial\Service\SetupService;
use App\Exception\UserFacingException;
use App\Support\UI\Toast;
use App\Entity\User;
use App\Provider\WorkspaceProfileProvider;
use App\Security\Voter\WorkspaceVoter;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Psr\Log\LoggerInterface; 
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[IsGranted(WorkspaceVoter::ACCESS)]
class CreateProfileController extends AbstractController
{
    use WorkspaceGuards;

    public function __construct(
        private readonly WorkspaceProfileProvider $wsProvider,
        private readonly SetupService $setupService,
        private readonly LoggerInterface $logger
    ) {}
    
    #[Route("/create", name: "create", methods: ["GET", "POST"])]
    public function create(Request $request): Response
    {
        if ($this->wsProvider->getProfile()) {
            $this->addFlash(Toast::INFO, "Você já possui um perfil comercial.");
            return $this->redirectToRoute('wpc.index');
        }

        // Lógica de Criação
        $form = $this->createForm(ProfileFormType::class);
        $form->handleRequest($request);

        if ($form->isSubmitted()) {
            if ($form->isValid()) {
                try {
                    /** @var User $user */
                    $user = $this->getUser();
                    $this->setupService->create($form->getData(), $user);
                    
                    $this->addFlash(Toast::SUCCESS, "Perfil de negócio criado com sucesso!");
                    return $this->redirectToRoute('wpc.index');

                } catch (UserFacingException $e) {
                    $this->addFlash(Toast::ERROR, $e->getMessage());
                } catch (\Throwable $th) {
                    $this->logger->error("Erro na criação do perfil comercial.", ['exception' => $th]);
                    $this->addFlash(Toast::ERROR, "Algo deu errado, não foi possível criar o perfil.");
                }
            } else {
                $this->addFlash(Toast::ERROR, "Por favor, corrija os erros no formulário.");
            }
        }

        return $this->render('@wpc/create_profile.html.twig', [
            'form' => $form->createView(),
        ]);
    }
}
