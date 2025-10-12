<?php

namespace App\Bundles\PaymentBundle\Controller;

use App\Bundles\PaymentBundle\PaymentBundleConfig;
use App\Bundles\PaymentBundle\Service\Gateway\Stripe\ConnectAccountService;
use App\Bundles\Workspace\Contracts\WorkspaceProfileInterface;
use App\Entity\User;
use App\Provider\UserProvider;
use App\Provider\WorkspaceProfileProvider;
use Psr\Log\LoggerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;

#[Route('/test/stripe', name: 'test_stripe.')]
class TestController extends AbstractController
{
    private ?WorkspaceProfileInterface $profile = null;
    private ?string $workspaceUrl = null;

    public function __construct(
        private readonly PaymentBundleConfig $config,
        private readonly ConnectAccountService $connectAccountService,
        private readonly UserProvider $userProvider,
        private readonly WorkspaceProfileProvider $workspaceProfileProvider,
        private readonly LoggerInterface $logger,
    ) {
        $this->profile = $this->workspaceProfileProvider->getProfile();
        if (!$this->profile) {
            throw $this->createNotFoundException('Workspace profile not found.');
        }
        $this->workspaceUrl = $this->workspaceProfileProvider->getWorkspaceUrl();
        if (!$this->workspaceUrl) {
            throw $this->createNotFoundException('Workspace URL not found.');
        }
    }

    #[Route('/connect/onboarding', name: 'stripe_connect_onboarding')]
    public function onboarding(): Response
    {
        /** @var User $user */
        $user = $this->getUser();

        $refreshUrl = $this->generateUrl('payment_bundle.test_stripe.stripe_connect_onboarding', [], UrlGeneratorInterface::ABSOLUTE_URL);
        $returnUrl = $this->generateUrl('app_user.hub', [], UrlGeneratorInterface::ABSOLUTE_URL);

        $url = null; //$this->connectAccountService->createOnboardingLink($user, $refreshUrl, $returnUrl);

        if (!$url) {
            $this->addFlash('error', 'Não foi possível gerar o link de conexão com o Stripe.');
            return $this->redirectToRoute('app_user.hub');
        }

        return $this->redirect($url);
    }


    // Delete account
    #[Route('/delete-connect-account', name: 'delete_connect_account')]
    public function deleteConnectAccount(): Response
    {
        $user = $this->getUser();
        if (!$user) {
            throw $this->createAccessDeniedException('Usuário não autenticado.');
        }

        try {
            $this->connectAccountService->deleteAccount($this->profile);
            $this->addFlash('success', 'Conta Stripe Connect deletada com sucesso.');
        } catch (\Exception $e) {
            $this->addFlash('error', 'Erro ao deletar conta Stripe Connect: ' . $e->getMessage());
        }

        return $this->redirectToRoute('app_user.hub');
    }
    

    #[Route('/create-connect-account', name: 'create_connect_account')]
    public function createConnectAccount(): Response
    {
        $user = $this->getUser();
        if (!$user) {
            throw $this->createAccessDeniedException('Usuário não autenticado.');
        }

        try {
            $account = $this->connectAccountService->getOrCreateAccount($user);
            $this->addFlash('success', 'Conta Stripe Connect criada/obtida com sucesso: ' . $account->getAccountId());
        } catch (\Exception $e) {
            $this->addFlash('error', 'Erro ao criar/obter conta Stripe Connect: ' . $e->getMessage());
        }

        return $this->redirectToRoute('app_user.hub'); // Redirecione para onde for apropriado
    }

/*     #[Route('/onboard-connect-account', name: 'onboard_connect_account')]
    public function onboardConnectAccount(): Response
    {
        $user = $this->getUser();
        if (!$user) {
            throw $this->createAccessDeniedException('Usuário não autenticado.');
        }

        try {
            $account = $this->connectAccountService->getAccount($user);

            if (!$account) {
                $this->addFlash('error', 'Nenhuma conta Stripe Connect encontrada para este usuário. Crie uma primeiro.');
                return $this->redirectToRoute('test_stripe.create_connect_account');
            }

            $onboardingUrl = $this->connectOnboardingService->generateOnboardingUrl($account);

            if ($onboardingUrl) {
                return $this->redirect($onboardingUrl);
            }

            $this->addFlash('error', 'Não foi possível gerar o link de onboarding. Tente novamente.');
        } catch (\Exception $e) {
            $this->addFlash('error', 'Erro ao iniciar o onboarding da conta Stripe Connect: ' . $e->getMessage());
        }

        return $this->redirectToRoute('app_user.hub');
    } */
}

