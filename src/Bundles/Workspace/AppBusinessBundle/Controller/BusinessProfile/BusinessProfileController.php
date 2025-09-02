<?php

namespace App\Bundles\Workspace\AppBusinessBundle\Controller\BusinessProfile;

use App\Bundles\Workspace\AppBusinessBundle\Action\BusinessProfile\ProfileUpdateAction;
use App\Bundles\Workspace\AppBusinessBundle\Entity\CommercialAccount;
use App\Bundles\Workspace\AppBusinessBundle\Form\BusinessLogoFormType;
use App\Bundles\Workspace\AppBusinessBundle\Form\BusinessProfileFormType;
use App\Bundles\Workspace\AppBusinessBundle\Service\BusinessContext;
use App\Support\UI\Toast;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Psr\Log\LoggerInterface;

#[IsGranted('ROLE_BUSINESS_MANAGER')]
class BusinessProfileController extends AbstractController
{
    public function __construct(
        private readonly BusinessContext $businessContext,
        private readonly ProfileUpdateAction $profileUpdateAction,
        private readonly LoggerInterface $logger
    ) {}

    /**
     * Exibe a página do perfil comercial com todos os dados e formulários.
     */
    #[Route('/', name: 'profile', methods: ['GET'])]
    public function profile(): Response
    {
        $commercialAccount = $this->getCommercialAccountOrRedirect(false);
        if ($commercialAccount === null) {
            return $this->redirectToRoute('app_business.profile_create_wizard_start');
        }

        $logoForm = $this->createForm(BusinessLogoFormType::class, ['current_logo_proportion' => $commercialAccount->getLogoType()->value]);
        $formProfile = $this->getProfileForm($commercialAccount);
        
        return $this->render('@AppBusiness/business_profile/index.html.twig', [
            'commercialAccount' => $commercialAccount,
            'logoForm' => $logoForm->createView(),
            'formProfile' => $formProfile->createView()
        ]);
    }

    /**
     * Atualiza o perfil comercial via formulário.
     */
    #[Route('/profile/update', name: 'profile_update', methods: ['POST'])]
    public function updateProfile(Request $request): Response
    {
        $commercialAccount = $this->getCommercialAccountOrRedirect();
        if ($commercialAccount === null) {
            return $this->redirectToRoute('app_business.profile_create_wizard_start');
        }

        $form = $this->getProfileForm($commercialAccount);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            try {
                // Ação para salvar as alterações do perfil
                $this->profileUpdateAction->execute($request, ["form" => $form, "commercial_account" => $commercialAccount]);
                $this->addFlash(Toast::SUCCESS, 'Perfil atualizado com sucesso.');
            } catch (\Exception $e) {
                $this->logger->error('Erro ao atualizar o perfil: ' . $e->getMessage());
                $this->addFlash(Toast::ERROR, 'Algo deu errado, não foi possível atualizar o perfil.');
            }
        } elseif ($form->isSubmitted() && !$form->isValid()) {
            // Lógica para obter a primeira mensagem de erro e exibir como toast
            $errors = $form->getErrors(true);
            $firstError = $errors->current();
            $errorMessage = $firstError ? $firstError->getMessage() : 'O formulário contém erros.';
            $this->addFlash(Toast::ERROR, $errorMessage);
            $this->logger->error('Formulário de perfil inválido.', ['errors' => $errors]);
        }

        return $this->redirectToRoute('app_business.profile');
    }

    /**
     * Cria e retorna o formulário do perfil de negócio.
     */
    private function getProfileForm(CommercialAccount $commercialAccount): FormInterface
    {
        return $this->createForm(BusinessProfileFormType::class, $commercialAccount);
    }
    
    /**
     * Obtém o perfil comercial, adiciona um flash de erro e retorna nulo se não encontrado.
     */
    private function getCommercialAccountOrRedirect(bool $showToast = true): ?CommercialAccount
    {
        $commercialAccount = $this->businessContext->getCommercialAccount();
        if ($commercialAccount === null) {
            $this->logger->error('CommercialAccount nulo após a requisição.');
            if ($showToast) {
                $this->addFlash(Toast::ERROR, 'Não foi possível acessar seu perfil comercial.');
            }
        }

        return $commercialAccount;
    }
}
