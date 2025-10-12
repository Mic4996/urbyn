<?php

namespace App\Bundles\PaymentBundle\Controller;

use App\Bundles\PaymentBundle\Service\Gateway\Stripe\BillingPortalService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/billing-portal', name: 'billing_portal.')]
#[IsGranted('ROLE_USER')]
class BillingPortalController extends AbstractController
{
    public function __construct(
        private readonly BillingPortalService $billingPortalService
    ) {}

    /**
     * Cria uma sessão do portal de faturamento e redireciona o usuário.
     *
     * @param string $_returnRoute Nome da rota para retorno após sair do portal
     */
    #[Route('/session/{_returnRoute}', name: 'create_session', defaults: ['_returnRoute' => 'app_user.subscription'])]
    public function createSession(string $_returnRoute): Response
    {
        $user = $this->getUser();
        if (!$user) {
            $this->addFlash('error', 'Você precisa estar logado para acessar o portal de faturamento.');
            return $this->redirectToRoute('app_login');
        }

        $portalUrl = $this->billingPortalService->generatePortalUrl($user, $_returnRoute);

        if ($portalUrl) {
            return new RedirectResponse($portalUrl);
        }

        $this->addFlash('error', 'Não foi possível acessar o portal de faturamento. Tente novamente mais tarde.');
        return $this->redirectToRoute('app_user.hub');
    }
}
