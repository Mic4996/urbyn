<?php

namespace App\Bundles\Workspace\AppBusinessBundle\Controller\BusinessProfile;

use App\Bundles\Workspace\AppBusinessBundle\Entity\CommercialAccount;
use App\Bundles\Workspace\AppBusinessBundle\Form\ProfileHandleFormType;
use App\Bundles\Workspace\AppBusinessBundle\Service\BusinessContext;
use App\Bundles\Workspace\AppBusinessBundle\Service\BusinessProfile\CommercialHandleService;
use App\Exception\UserFacingException;
use App\Support\UI\Toast;
use Psr\Log\LoggerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[IsGranted('ROLE_BUSINESS_MANAGER')]
class ProfileHandleController extends AbstractController
{
    public function __construct(
        private readonly BusinessContext $businessContext,
        private readonly CommercialHandleService $handleService,
        private readonly LoggerInterface $logger
    ) {}

    /**
     * Exibe a página de gerenciamento do handle.
     */
    #[Route("/handle", name: "handle", methods: ["GET"])]
    public function handle(Request $request): Response
    {
        $commercialAccount = $this->getCommercialAccountOrRedirect();
        if ($commercialAccount === null) {
            return $this->redirectToRoute('app_business.profile');
        }

        $form = $this->createForm(ProfileHandleFormType::class, $commercialAccount);

        $lastHandle = $this->handleService->getLastHandleByProfile($commercialAccount);
        $result = $this->handleService->getPaginatedHistory($commercialAccount, $request);

        return $this->render('@AppBusiness/business_profile/handle.html.twig', [
            'commercial_account' => $commercialAccount,
            'form' => $form->createView(),
            'lastHandle' => $lastHandle,
            'history' => $result['history'],
            'pagination' => $result['pagination'],
        ]);
    }
    
    /**
     * Processa a submissão do formulário para atualizar o handle.
     */
    #[Route("/handle/update", name: "handle_update", methods: ["POST"])]
    public function updateHandle(Request $request): Response
    {
        $commercialAccount = $this->getCommercialAccountOrRedirect();
        if ($commercialAccount === null) {
            return $this->redirectToRoute('app_business.profile');
        }

        $form = $this->createForm(ProfileHandleFormType::class, $commercialAccount);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            try {
                $this->handleService->update($form, $commercialAccount);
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

        return $this->redirectToRoute('app_business.handle');
    }

    /**
     * Obtém o perfil comercial ou adiciona um flash e retorna nulo se não encontrado.
     */
    private function getCommercialAccountOrRedirect(): ?CommercialAccount
    {
        $commercialAccount = $this->businessContext->getCommercialAccount();
        if ($commercialAccount === null) {
            $this->logger->error('CommercialAccount nulo após a requisição.');
            $this->addFlash(Toast::ERROR, 'Não foi possível acessar seu perfil comercial.');
        }

        return $commercialAccount;
    }
}
