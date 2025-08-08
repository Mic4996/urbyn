<?php

namespace App\Bundles\Workspace\AppBusinessBundle\Controller\BusinessProfile;

use App\Bundles\Workspace\AppBusinessBundle\Action\BusinessProfile\LogoUpdaterAction;
use App\Bundles\Workspace\AppBusinessBundle\Builder\BusinessProfile\CommercialAccountDashboardPageBuilder;
use App\Bundles\Workspace\AppBusinessBundle\Entity\CommercialAccount;
use App\Bundles\Workspace\AppBusinessBundle\Service\BusinessContext;
use App\Support\UI\Toast;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Psr\Log\LoggerInterface;
use Symfony\Component\HttpFoundation\Request;

#[IsGranted('ROLE_BUSINESS_MANAGER')]
class LogoUpdaterController extends AbstractController
{
    public function __construct(
        private readonly BusinessContext $businessContext,
        private readonly CommercialAccountDashboardPageBuilder $pageBuilder,
        private readonly LoggerInterface $logger
    ) {}

    #[Route('/logo-update', name: 'logo_update', methods: ['POST'])]
    public function update(
        Request $request, 
        LogoUpdaterAction $action
        ): Response {

        /** @var CommercialAccount|null $commercialAccount */
        $commercialAccount = $this->businessContext->getCommercialAccount();
        if ($commercialAccount === null) {
            $this->logger->error('CommercialAccount nulo após resolução. Redirecionando para criação.');
            $this->addFlash(Toast::ERROR, 'Não foi possivel salvar a logo.');
            // Redireciona para a rota de criação do perfil comercial
            return $this->redirectToRoute('app_business.workspace');
        }

        return $action->build($request, ['commercial_account' => $commercialAccount]);
    }

}
