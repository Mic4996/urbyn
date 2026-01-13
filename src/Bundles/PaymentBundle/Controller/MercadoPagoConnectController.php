<?php

namespace App\Bundles\PaymentBundle\Controller;

use App\Bundles\Core\Entity\Notification;
use App\Bundles\Core\Service\NotificationService;
use App\Bundles\Core\Service\Workspace\WorkspaceUrlResolver;
use App\Bundles\PaymentBundle\Config\PaymentGatewayRegistry;
use App\Bundles\PaymentBundle\Entity\MercadoPagoConnectAccount;
use App\Bundles\PaymentBundle\Entity\PaymentMethodSetting;
use App\Bundles\PaymentBundle\Enum\Gateway;
use App\Bundles\PaymentBundle\Form\GatewayPaymentMethodsType;
use App\Bundles\PaymentBundle\Form\MercadoPagoDisconnectType;
use App\Bundles\PaymentBundle\Service\Gateway\MercadoPago\Connect\MercadoPagoConnectService;
use App\Bundles\PaymentBundle\Service\PaymentConfigurationGuard;
use App\Bundles\Core\Contracts\Workspace\WorkspaceProfileInterface;
use App\Exception\UserFacingException;
use App\Provider\WorkspaceProfileProvider;
use App\Support\UI\Toast;
use Doctrine\ORM\EntityManagerInterface;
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
        private readonly PaymentGatewayRegistry $gatewayRegistry,
        private readonly WorkspaceUrlResolver $urlResolver,
        private readonly EntityManagerInterface $em,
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

        $form = $this->createForm(MercadoPagoDisconnectType::class);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            try {
                $this->connectService->disconnectAccount($localAccount, $paymentMethodSetting);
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

    #[Route('/update-methods/{id}', name: 'update_methods', methods: ['POST'])]
    public function updateMethods(
        Request $request, 
        MercadoPagoConnectAccount $account,
        PaymentConfigurationGuard $guard
    ): Response {
        
        // Verifica se as configurações estão travadas por causa de pedidos pendentes
        if ($guard->isConfigurationLocked($account->getProfile())) {
            $this->addFlash(Toast::ERROR, 'Não é possível alterar os métodos agora. Existem pedidos pendentes de pagamento usando o Mercado Pago.');
            return $this->redirect($this->urlResolver->resolveRoute('gateway.index', ['workspace_profile_id' => $account->getProfile()->getId()]));
        }

        // Capturamos o estado inicial antes do formulário alterar a entidade
        $wasAlreadySilent = !$account->isAllowPix() && 
                            !$account->isAllowCreditCard() && 
                            !$account->isAllowTicket();

        $gatewayConfig = $this->gatewayRegistry->get(Gateway::MERCADOPAGO->value);
        $form = $this->createForm(GatewayPaymentMethodsType::class, $account, [
            'gateway_config' => $gatewayConfig,
        ]);

        $form->handleRequest($request);

        // Url de retorno
        $returnUrl = $this->urlResolver->resolveRoute('gateway.index', ['workspace_profile_id' => $account->getProfile()->getId()]) ?? $this->workspaceUrl;

        if ($form->isSubmitted() && $form->isValid()) {
            $this->em->flush();

            // Verificamos o novo estado
            $isSilentNow = !$account->isAllowPix() && 
                           !$account->isAllowCreditCard() && 
                           !$account->isAllowTicket();

            // Só notifica se ACABOU de ficar silencioso (mudança de estado)
            if ($isSilentNow && !$wasAlreadySilent) {
                $this->notificationService->notifyWorkspace(
                    $account->getProfile()->getId(),
                    'Gateway Mercado Pago sem métodos ativos',
                    'Atenção: A conta ' . $account->getEmail() . ' está sem métodos de pagamento ativos no checkout.',
                    Notification::TYPE_WARNING,
                    $returnUrl
                );
            }
            
            $this->addFlash(Toast::SUCCESS, 'Preferências do Mercado Pago atualizadas.');
        }

        return $this->redirect($this->urlResolver->resolveRoute('gateway.index', ['workspace_profile_id' => $account->getProfile()->getId()]) ?? $this->workspaceUrl);
    }
}
