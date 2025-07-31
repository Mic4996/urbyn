<?php

namespace App\Bundles\Workspace\AppBusinessBundle\Controller\BusinessProfile;

use App\Bundles\Workspace\AppBusinessBundle\Builder\BusinessProfile\CommercialAccountDashboardPageBuilder;
use App\Bundles\Workspace\Service\WorkspaceProfileResolverRegistry;
use App\Bundles\Workspace\AppBusinessBundle\Entity\CommercialAccount;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Psr\Log\LoggerInterface;
use Symfony\Component\HttpFoundation\Request;

#[IsGranted('ROLE_BUSINESS_MANAGER')]
class BusinessDashboardController extends AbstractController
{
    public function __construct(
        private readonly WorkspaceProfileResolverRegistry $workspaceProfileResolverRegistry,
        private readonly CommercialAccountDashboardPageBuilder $pageBuilder,
        private readonly LoggerInterface $logger
    ) {}

    #[Route('/', name: 'dashboard')]
    public function dashboard(Request $request): Response
    {
        /** @var CommercialAccount|null $commercialAccount */
        $commercialAccount = $this->workspaceProfileResolverRegistry->resolveForCurrentUser();
        if ($commercialAccount === null) {
            $this->logger->error('CommercialAccount nulo após resolução. Redirecionando para criação.');
            // Redireciona para a rota de criação do perfil comercial
            return $this->redirectToRoute('app_business.profile_create_wizard_start');
        }

        return $this->pageBuilder->build($request, ['commercial_account' => $commercialAccount]);
    }
}
