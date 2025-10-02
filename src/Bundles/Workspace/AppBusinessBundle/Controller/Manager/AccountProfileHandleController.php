<?php

namespace App\Bundles\Workspace\AppBusinessBundle\Controller\Manager;

use App\Bundles\Workspace\AppBusinessBundle\Context\BusinessContext;
use App\Bundles\Workspace\AppBusinessBundle\Entity\CommercialAccount;
use App\Bundles\Workspace\AppBusinessBundle\Form\ProfileHandleFormType;
use App\Bundles\Workspace\AppBusinessBundle\Service\BusinessProfile\CommercialHandleService;
use App\Exception\UserFacingException;
use App\Support\UI\Toast;
use Psr\Log\LoggerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route(
    '/handle',
    name: 'handle.',
    defaults: [
        'context' => BusinessContext::MANAGER,
        '_business_id' => [
            'fail_route' => 'business_manager.profile.index',
            'fail_params' => ['business_id' => null]
        ]
    ],
    methods: ['GET', 'POST']
)]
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
    public function index(CommercialAccount $commercialAccount, Request $request): Response
    {
        $form = $this->createForm(ProfileHandleFormType::class, $commercialAccount);

        $lastHandle = $this->handleService->getLastHandleByProfile($commercialAccount);
        $result = $this->handleService->getPaginatedHistory($commercialAccount, $request);

        return $this->render('@AppBusiness/profile_handle.html.twig', [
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
    public function update(CommercialAccount $commercialAccount, Request $request): Response
    {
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

        return $this->redirectToRoute('business_manager.handle.index', [
            'business_id' => $commercialAccount->getId()
        ]);
    }
    
}
