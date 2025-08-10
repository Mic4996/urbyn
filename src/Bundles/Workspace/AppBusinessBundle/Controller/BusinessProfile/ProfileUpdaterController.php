<?php

namespace App\Bundles\Workspace\AppBusinessBundle\Controller\BusinessProfile;

use App\Bundles\Workspace\AppBusinessBundle\Action\BusinessProfile\ProfileUpdateAction;
use App\Bundles\Workspace\AppBusinessBundle\Entity\CommercialAccount;
use App\Bundles\Workspace\AppBusinessBundle\Service\BusinessContext;
use App\Support\UI\Toast;
use Psr\Log\LoggerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/profile', name: 'profile_')]
#[IsGranted('ROLE_BUSINESS_MANAGER')]
class ProfileUpdaterController extends AbstractController
{
    public function __construct(
        private readonly BusinessContext $businessContext,
        private readonly ProfileUpdateAction $action,
        private readonly LoggerInterface $logger
    ) {}

    #[Route('/edit', name: 'edit', methods: ['GET', 'POST'])]
    public function edit(Request $request): Response
    {
        /** @var CommercialAccount|null $commercialAccount */
        $commercialAccount = $this->businessContext->getCommercialAccount();
        if ($commercialAccount === null) {
            $this->logger->error('CommercialAccount nulo após resolução. Redirecionando para criação.');
            $this->addFlash(Toast::ERROR, 'Não foi possivel atualizar o perfil.');
            // Redireciona para a rota de criação do perfil comercial
            return $this->redirectToRoute('app_business.workspace');
        }

        // Obter o formulário de perfil de negócio
        $formProfile = $this->action->getForm($request, $commercialAccount);
        return $this->action->execute($request, ['form' => $formProfile, 'commercial_account' => $commercialAccount]);
    }
}
