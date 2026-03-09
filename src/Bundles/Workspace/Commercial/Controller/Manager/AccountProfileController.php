<?php

namespace App\Bundles\Workspace\Commercial\Controller\Manager;

use App\Bundles\Workspace\Commercial\Form\BusinessLogoFormType;
use App\Bundles\Core\Controller\Workspace\Trait\WorkspaceGuards;
use App\Bundles\Core\Traits\Http\HttpResponderTrait;
use App\Bundles\Workspace\Commercial\Form\ProfileFormType;
use App\Provider\SubscriptionProvider;
use App\Provider\WorkspaceProfileProvider;
use App\Security\Voter\WorkspaceVoter;
use App\Support\UI\Toast;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Psr\Log\LoggerInterface;

#[IsGranted(WorkspaceVoter::ACCESS)]
class AccountProfileController extends AbstractController
{
    use WorkspaceGuards;
    use HttpResponderTrait;

    public function __construct(
        private readonly SubscriptionProvider $subProvider,
        private readonly WorkspaceProfileProvider $wsProvider,
        private readonly LoggerInterface $logger
    ) {}

    #[Route('/', name: 'index', methods: ['GET'])]
    public function index(): Response
    {
        $profile = $this->workspace($this->wsProvider, $this->subProvider);
        
        $logoForm = $this->createForm(BusinessLogoFormType::class, null, [
            'current_logo_proportion' => $profile->getLogoType()->value
        ]);
        $formProfile = $this->createForm(ProfileFormType::class, $profile);
        
        return $this->render('@wpc/index.html.twig', [
            'logoForm' => $logoForm->createView(),
            'formProfile' => $formProfile->createView(),
        ]);
    }

    /**
     * Atualiza o perfil comercial via formulário.
     */
    #[Route('/update', name: 'update', methods: ['POST'])]
    public function update(Request $request, EntityManagerInterface $em): Response
    {
        $profile = $this->workspace($this->wsProvider, $this->subProvider);
        
        $form = $this->createForm(ProfileFormType::class, $profile);
        $form->handleRequest($request);

        if ($form->isSubmitted()) {
            if ($form->isValid()) {
                $em->flush();
                $this->addFlash(Toast::SUCCESS, "Perfil atualizado com sucesso!");
            } else {
                $errorMessage = $this->getFirstFormError($form);
                $this->addFlash(Toast::ERROR, $errorMessage ?? "Por favor, corrija os erros no formulário.");
            }
        }
        return $this->redirectToRoute('wpc.index');
    }
    
}
