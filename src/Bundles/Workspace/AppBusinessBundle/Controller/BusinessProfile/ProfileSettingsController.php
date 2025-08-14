<?php

namespace App\Bundles\Workspace\AppBusinessBundle\Controller\BusinessProfile;

use App\Bundles\Workspace\AppBusinessBundle\Builder\BusinessProfile\ProfileSettingsPageBuilder;
use App\Bundles\Workspace\AppBusinessBundle\Entity\CommercialAccount;
use App\Bundles\Workspace\AppBusinessBundle\Service\BusinessContext;
use App\Support\UI\Toast;
use Psr\Log\LoggerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[IsGranted('ROLE_BUSINESS_MANAGER')]
class ProfileSettingsController extends AbstractController
{

    public function __construct(
        private readonly BusinessContext $businessContext,
        private readonly LoggerInterface $logger
    ) {}

    #[Route("/settings", name: "settings", methods: ["POST", "GET"])]
    public function settings(Request $request, ProfileSettingsPageBuilder $builder): Response
    {

        $commercialAccount = $this->getCommercialAccountOrRedirect();
        if ($commercialAccount === null) {
            return $this->redirectToRoute('app_business.profile');
        }

        return $builder->build($request, [
            'visible_fields' => ['isActive'],
            'template' => '@AppBusiness/business_profile/settings.html.twig'
        ]);
    }

    #[Route("/absence-message", name: "absence_message", methods: ["POST", "GET"])]
    public function absenceMessage(Request $request, ProfileSettingsPageBuilder $builder): Response
    {

        $commercialAccount = $this->getCommercialAccountOrRedirect();
        if ($commercialAccount === null) {
            return $this->redirectToRoute('app_business.profile');
        }

        return $builder->build($request, [
            'visible_fields' => ['absenceMessage'],
            'template' => '@AppBusiness/business_profile/absence_message.html.twig'
        ]);
    }

    /**
     * Obtém o perfil comercial ou adiciona um flash e retorna nulo se não encontrado.
     *
     * @return CommercialAccount|null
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
