<?php

namespace App\Bundles\PaymentBundle\Controller;

use App\Bundles\CoreBundle\Entity\Notification;
use App\Bundles\CoreBundle\Service\NotificationService;
use App\Bundles\PaymentBundle\Entity\PaymentMethodSetting;
use App\Bundles\PaymentBundle\Enum\Gateway;
use App\Bundles\PaymentBundle\Form\MercadoPagoDisconnectType;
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
        private readonly NotificationService $notificationService,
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
    public function authorize(): Response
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

    #[Route(path: '/disconnect', name: 'disconnect', methods: ['POST'])]
    public function disconnectAccount(Request $request): Response {

        $localAccount = $this->profile->getMercadoPagoConnectAccount();
        if (!$localAccount) {
            $this->addFlash(Toast::WARNING, 'Nenhuma conta Mercado Pago conectada para desconectar.');
            return $this->redirect($this->workspaceUrl);
        }

        /** @var PaymentMethodSetting|null $paymentMethodSetting */
        $paymentMethodSetting = $this->profile->getPaymentMethodSetting();

        // Verificamos se era a conta padrão ANTES de desconectar
        $wasDefault = $paymentMethodSetting !== null && $paymentMethodSetting->getDefaultOnlinePaymentGateway() === Gateway::MERCADOPAGO->value
        && $localAccount->isDefault();

        $form = $this->createForm(MercadoPagoDisconnectType::class);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            try {
                $this->connectService->disconnectAccount($localAccount, $wasDefault, $paymentMethodSetting);

                // Se a conta desconectada era a padrão, notificar o usuário para configurar outra
                if ($wasDefault) {
                    $this->notificationService->notifyWorkspace(
                        (int) $this->profile->getId(),
                        'Conta Mercado Pago desconectada',
                        'A conta Mercado Pago padrão foi desconectada. Por favor, conecte uma nova conta para continuar recebendo pagamentos.',
                        Notification::TYPE_WARNING,
                        $this->generateUrl('commercial_manager.receivables.index', ['workspace_profile_id' => $this->profile->getId()])
                    );
                }

                $this->addFlash(Toast::SUCCESS, 'Conta Mercado Pago desconectada com sucesso.');
            } catch (UserFacingException $e) {
                $this->logger->warning('[PaymentBundle] Erro ao desconectar conta do Mercado Pago.', [
                    'exception' => $e,
                    'workspace_profile' => $this->profile->getId(),
                ]);
                $this->addFlash(Toast::ERROR, $e->getMessage());
            } catch (\Throwable $e) {
                $this->logger->error('[PaymentBundle] Erro fatal ao desconectar conta do Mercado Pago.', [
                    'exception' => $e,
                    'workspace_profile' => $this->profile->getId(),
                ]);
                $this->addFlash(Toast::ERROR, 'Ocorreu um erro inesperado ao tentar desconectar sua conta Mercado Pago.');
            }
        } else {
            $this->addFlash(Toast::ERROR, 'Formulário inválido ao tentar desconectar a conta Mercado Pago.');
        }

        return $this->redirect($this->workspaceUrl);
    }
}
