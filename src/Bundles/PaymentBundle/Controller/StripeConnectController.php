<?php

namespace App\Bundles\PaymentBundle\Controller;

use App\Bundles\PaymentBundle\Service\Gateway\Stripe\ConnectAccountService;
use App\Bundles\Workspace\Contracts\WorkspaceProfileInterface;
use App\Exception\UserFacingException;
use App\Provider\AppProvider;
use App\Provider\UserProvider;
use App\Provider\WorkspaceProfileProvider;
use App\Support\UI\Toast;
use Psr\Log\LoggerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route(path: '/stripe/connect', name: 'stripe_connect.')]
#[IsGranted('IS_AUTHENTICATED_FULLY')]
class StripeConnectController extends AbstractController
{
    private ?WorkspaceProfileInterface $profile = null;
    private ?string $workspaceUrl = null;

    public function __construct(
        private readonly AppProvider $appProvider,
        private readonly ConnectAccountService $connectService,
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

    /**
     * Gera o link de onboarding do Stripe Connect e redireciona o usuário.
     */
    #[Route(path: '/onboarding', name: 'onboarding', methods: ['GET'])]
    public function onboarding(Request $request): Response
    {
        try {
            // Obter os valores codificados da query string.
            $refreshUrlParam = $request->query->getString('refresh_url');
            $returnUrlParam = $request->query->getString('return_url');

            // Validar se os parâmetros foram fornecidos.
            if (empty($refreshUrlParam) || empty($returnUrlParam)) {
                $this->logger->error('[PaymentBundle] refresh_url ou return_url não fornecidos para o onboarding do Stripe.', [
                    'workspace_profile' => $this->profile->getId(),
                ]);
                $this->addFlash(Toast::ERROR, 'Parâmetros de redirecionamento ausentes para o onboarding do Stripe.');
                return $this->redirect($this->workspaceUrl);
            }
            
            // Decodificar as rotas
            $refreshUrl = urldecode($refreshUrlParam);
            $returnUrl = urldecode($returnUrlParam);
            
            // Gerar a URL Absoluta (Stripe exige URLs absolutas, ex: https://dominio.com/callback)
            $refreshUrlAbsolute = $request->getUriForPath($refreshUrl);
            $returnUrlAbsolute = $request->getUriForPath($returnUrl);
            
            // Última validação: As URLs absolutas devem ser URLs válidas e não vazias
            if (!filter_var($refreshUrlAbsolute, FILTER_VALIDATE_URL) || !filter_var($returnUrlAbsolute, FILTER_VALIDATE_URL)) {
                $this->logger->error('[PaymentBundle] URLs de retorno inválidas após decodificação.', [
                    'refresh_url_decoded' => $refreshUrl,
                    'return_url_decoded' => $returnUrl,
                    'workspace_profile' => $this->profile->getId(),
                ]);
                $this->addFlash(Toast::ERROR, 'URLs de redirecionamento fornecidas são inválidas.');
                return $this->redirect($this->workspaceUrl);
            }

            $onboardingUrl = $this->connectService->createOnboardingLink(
                $this->profile, $refreshUrlAbsolute, $returnUrlAbsolute
            );

            if (!$onboardingUrl) {
                $this->addFlash(Toast::ERROR, 'Não foi possível gerar o link de onboarding do Stripe.');
                return $this->redirect($this->workspaceUrl);
            }

            return new RedirectResponse($onboardingUrl);
        
        } catch (UserFacingException $e) {
            $this->logger->warning('[PaymentBundle] Erro ao gerar link de onboarding do Stripe', [
                'exception' => $e,
                'workspace_profile' => $this->profile->getId(),
            ]);

            $this->addFlash(Toast::ERROR, $e->getMessage());
            return $this->redirect($this->workspaceUrl);
        } catch (\Throwable $e) {
            $this->logger->error('[PaymentBundle] Erro ao gerar link de onboarding do Stripe', [
                'exception' => $e,
                'worksapce_profile' => $this->profile->getId(),
            ]);

            $this->addFlash(Toast::ERROR, 'Ocorreu um erro ao tentar iniciar a configuração da sua conta de pagamentos.');
            return $this->redirect($this->workspaceUrl);
        }
    }

    /**
     * Gera o link para acessar o Express Dashboard do Stripe Connect
     */
    #[Route(path: '/login-express-dashboard', name: 'login_link', methods: ['GET'])]
    public function loginLink(): Response
    {
        try {

            $updateUrl = $this->connectService->createLoginLink(
                $this->profile
            );

            if (!$updateUrl) {
                $this->addFlash(Toast::ERROR, 'Não foi possível gerar o link de login do Express Dashboard do Stripe.');
                return $this->redirect($this->workspaceUrl);
            }

            return new RedirectResponse($updateUrl);
        
        } catch (UserFacingException $e) {
            $this->logger->warning('[PaymentBundle] Erro ao gerar link de login do Express Dashboard do Stripe.', [
                'exception' => $e,
                'workspace_profile' => $this->profile->getId(),
            ]);

            $this->addFlash(Toast::ERROR, $e->getMessage());
            return $this->redirect($this->workspaceUrl);
        } catch (\Throwable $e) {
            $this->logger->error('[PaymentBundle] Erro fatal ao gerar link de login do Express Dashboard do Stripe.', [
                'exception' => $e,
                'worksapce_profile' => $this->profile->getId(),
            ]);

            $this->addFlash(Toast::ERROR, 'Ocorreu um erro inesperado ao tentar iniciar o acesso ao painel de controle da sua conta de pagamentos.');
            return $this->redirect($this->workspaceUrl);
        }
    }
}
