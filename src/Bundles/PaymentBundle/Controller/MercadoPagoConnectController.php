<?php

namespace App\Bundles\PaymentBundle\Controller;

use App\Bundles\PaymentBundle\Service\Gateway\MercadoPago\Connect\MercadoPagoConnectService;
use App\Bundles\Workspace\Contracts\WorkspaceProfileInterface;
use App\Exception\UserFacingException;
use App\Provider\WorkspaceProfileProvider;
use App\Support\UI\Toast;
use Psr\Log\LoggerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route(path: '/mercadopago/connect', name: 'mercadopago_connect.')]
#[IsGranted('IS_AUTHENTICATED_FULLY')]
class MercadoPagoConnectController extends AbstractController
{
    private ?WorkspaceProfileInterface $profile = null;
    private ?string $workspaceUrl = null;

    public function __construct(
        private readonly MercadoPagoConnectService $connectService,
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
     * Redireciona o vendedor para o processo de autorização do Mercado Pago.
     */
    #[Route(path: '/authorize', name: 'authorize', methods: ['GET'])]
    public function authorize(Request $request): Response
    {
        try {
            $authorizationUrl = $this->connectService->getAuthorizationUrl($this->profile);
            if (!$authorizationUrl) {
                $this->addFlash(Toast::ERROR, 'Não foi possível iniciar a conexão com o Mercado Pago.');
                return $this->redirect($this->workspaceUrl);
            }

            return new RedirectResponse($authorizationUrl);

        } catch (UserFacingException $e) {
            $this->logger->warning('[PaymentBundle] Erro ao gerar link de autorização do Mercado Pago.', [
                'exception' => $e,
                'workspace_profile' => $this->profile->getId(),
            ]);
            $this->addFlash(Toast::ERROR, $e->getMessage());
            return $this->redirect($this->workspaceUrl);

        } catch (\Throwable $e) {
            $this->logger->error('[PaymentBundle] Erro fatal ao gerar link de autorização do Mercado Pago.', [
                'exception' => $e,
                'workspace_profile' => $this->profile->getId(),
            ]);
            $this->addFlash(Toast::ERROR, 'Ocorreu um erro inesperado ao tentar iniciar a conexão com o Mercado Pago.');
            return $this->redirect($this->workspaceUrl);
        }
    }

    /**
     * Callback do OAuth do Mercado Pago.
     */
    #[Route(path: '/callback', name: 'callback', methods: ['GET'])]
    public function callback(Request $request): Response
    {
        try {
            $account = $this->connectService->handleAuthorizationCallback($request);

            if (!$account) {
                $this->addFlash(Toast::ERROR, 'Não foi possível conectar sua conta Mercado Pago.');
                return $this->redirect($this->workspaceUrl);
            }

            $this->addFlash(Toast::SUCCESS, sprintf(
                'Conta Mercado Pago conectada com sucesso: %s',
                $account->getEmail()
            ));

            return $this->redirect($this->workspaceUrl);

        } catch (UserFacingException $e) {
            $this->logger->warning('[PaymentBundle] Erro ao processar callback do Mercado Pago.', [
                'exception' => $e,
                'workspace_profile' => $this->profile->getId(),
            ]);
            $this->addFlash(Toast::ERROR, $e->getMessage());
            return $this->redirect($this->workspaceUrl);

        } catch (\Throwable $e) {
            $this->logger->error('[PaymentBundle] Erro fatal ao processar callback do Mercado Pago.', [
                'exception' => $e,
                'workspace_profile' => $this->profile->getId(),
            ]);
            $this->addFlash(Toast::ERROR, 'Ocorreu um erro inesperado ao tentar conectar sua conta Mercado Pago.');
            return $this->redirect($this->workspaceUrl);
        }
    }
}
