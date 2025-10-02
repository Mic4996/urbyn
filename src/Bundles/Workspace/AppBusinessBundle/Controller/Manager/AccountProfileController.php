<?php

namespace App\Bundles\Workspace\AppBusinessBundle\Controller\Manager;

use App\Bundles\Workspace\AppBusinessBundle\Action\BusinessProfile\ProfileUpdateAction;
use App\Bundles\Workspace\AppBusinessBundle\Context\BusinessContext;
use App\Bundles\Workspace\AppBusinessBundle\Entity\CommercialAccount;
use App\Bundles\Workspace\AppBusinessBundle\Form\BusinessLogoFormType;
use App\Bundles\Workspace\AppBusinessBundle\Form\BusinessProfileFormType;
use App\Support\UI\Toast;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Psr\Log\LoggerInterface;

#[Route(
    name: 'profile.',
    defaults: [
        'context' => BusinessContext::MANAGER,
        '_business_id' => [
            'fail_route' => 'app_user.subscription',
            'fail_params' => []
        ]
    ],
    methods: ['GET', 'POST']
)]
#[IsGranted('COMMERCIAL_ACCOUNT_ACCESS')]
class AccountProfileController extends AbstractController
{
    public function __construct(
        private readonly ProfileUpdateAction $profileUpdateAction,
        private readonly LoggerInterface $logger
    ) {}

    /**
     * Exibe a página do perfil comercial com todos os dados e formulários.
     */
    #[Route('/', name: 'index', methods: ['GET'])]
    public function index(CommercialAccount $commercialAccount): Response
    {
        $logoForm = $this->createForm(BusinessLogoFormType::class, null, [
            'current_logo_proportion' => $commercialAccount->getLogoType()->value
        ]);
        $formProfile = $this->createForm(BusinessProfileFormType::class, $commercialAccount);
        
        return $this->render('@AppBusiness/profile_index.html.twig', [
            'logoForm' => $logoForm->createView(),
            'formProfile' => $formProfile->createView()
        ]);
    }

    /**
     * Atualiza o perfil comercial via formulário.
     */
    #[Route('/profile/update', name: 'update', methods: ['POST'])]
    public function updateProfile(CommercialAccount $commercialAccount, Request $request): Response
    {
        $form = $this->createForm(BusinessProfileFormType::class, $commercialAccount);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            return $this->profileUpdateAction->execute($request, ["form" => $form, "commercial_account" => $commercialAccount]);
        } elseif ($form->isSubmitted() && !$form->isValid()) {
            // Lógica para obter a primeira mensagem de erro e exibir como toast
            $errors = $form->getErrors(true);
            $firstError = $errors->current();
            $errorMessage = $firstError ? $firstError->getMessage() : 'O formulário contém erros.';
            $this->addFlash(Toast::ERROR, $errorMessage);
            $this->logger->error('Formulário de perfil inválido.', ['errors' => $errors]);
        }

        return $this->redirectToRoute('business_manager.profile.index', [
            'business_id' => $commercialAccount->getId()
        ]);
    }
    
}
