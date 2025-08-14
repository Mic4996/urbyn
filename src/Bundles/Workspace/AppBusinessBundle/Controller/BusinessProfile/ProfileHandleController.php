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

    #[Route("/handle", name: "handle", methods: ["POST", "GET"])]
    public function handle(Request $request): Response
    {
        /** @var CommercialAccount|null $commercialAccount */
        $commercialAccount = $this->businessContext->getCommercialAccount();
        if ($commercialAccount === null) {
            $this->logger->error('CommercialAccount nulo após resolução. Redirecionando para criação.');
            $this->addFlash(Toast::ERROR, 'Não foi possivel acessar a pagina de handles.');
            // Redireciona para a rota de criação do perfil comercial
            return $this->redirectToRoute('app_business.profile');
        } 

        $form = $this->createForm(ProfileHandleFormType::class, $commercialAccount);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            try {
                $this->handleService->update($form, $commercialAccount);
                $this->addFlash(
                    Toast::SUCCESS, 
                    "Alterações salvas com sucesso."
                );
                return $this->redirectToRoute('app_business.handle');
            } catch(UserFacingException $ufe) {
                $this->addFlash(
                    Toast::INFO, 
                    $ufe->getMessage()
                );
            } catch (\Throwable $e) {
                $this->addFlash(
                    Toast::ERROR, 
                    "Algo deu errado, Não foi possível salvar as alterações."
                ); 
            }
        }

        // Obtém o último histórico de handle
        $lastHandle = $this->handleService->getLastHandleByProfile($commercialAccount);

        // Obtém o histórico de handle paginado
        $result = $this->handleService->getPaginatedHistory($commercialAccount, $request);

        // Renderiza o template com o formulário.
        return $this->render('@AppBusiness/business_profile/handle.html.twig', [
            'commercial_account' => $commercialAccount,
            'form' => $form->createView(),
            'lastHandle' => $lastHandle,
            'history' => $result['history'],
            'pagination' => $result['pagination'],
        ]);
    }
}