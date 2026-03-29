<?php

namespace App\Bundles\PaymentBundle\Controller;

use App\Bundles\Core\Entity\Notification;
use App\Bundles\Core\Service\NotificationService;
use App\Bundles\Core\Service\Workspace\WorkspaceUrlResolver;
use App\Bundles\PaymentBundle\Config\PaymentGatewayRegistry;
use App\Bundles\PaymentBundle\Entity\MercadoPagoConnectAccount;
use App\Bundles\PaymentBundle\Enum\Gateway;
use App\Bundles\PaymentBundle\Form\GatewayPaymentMethodsType;
use App\Bundles\PaymentBundle\Form\MercadoPagoDisconnectType;
use App\Bundles\PaymentBundle\Service\Gateway\MercadoPago\Connect\MercadoPagoConnectService;
use App\Bundles\PaymentBundle\Service\PaymentConfigurationGuard;
use App\Bundles\Core\Controller\Workspace\Trait\WorkspaceGuards;
use App\Bundles\Core\Enum\Payment\PaymentFlow;
use App\Exception\UserFacingException;
use App\Provider\SubscriptionProvider;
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
    use WorkspaceGuards;

    public function __construct(
        private readonly SubscriptionProvider $subProvider,
        private readonly WorkspaceProfileProvider $wsProvider,
        private readonly MercadoPagoConnectService $connectService,
        private readonly NotificationService $notificationService,
        private readonly PaymentGatewayRegistry $gatewayRegistry,
        private readonly WorkspaceUrlResolver $urlResolver,
        private readonly EntityManagerInterface $em,
        private readonly LoggerInterface $logger,
    ) {
    }

    /**
     * Redireciona o vendedor para o processo de autorização do Mercado Pago.
     */
    #[Route(path: '/authorize', name: 'authorize', methods: ['GET'])]
    public function authorize(): Response
    {
        // Fallback de segurança para erros
        $fallbackUrl = $this->urlResolver->resolveRoute('settings.index', [
            'highlight' => 'payment_settings'
        ]);
        $profile = $this->workspace($this->wsProvider, $this->subProvider);

        try {
            
            $authorizationUrl = $this->connectService->getAuthorizationUrl($profile);
            if ($authorizationUrl) {
                return new RedirectResponse($authorizationUrl);
            }

            $this->addFlash(Toast::ERROR, 'Não foi possível iniciar a conexão com o Mercado Pago.');

        } catch (UserFacingException $e) {
            $this->logger->warning('[PaymentBundle] Erro ao gerar link de autorização.', [
                'exception' => $e,
                'workspace_profile' => $profile->getId(),
            ]);
            $this->addFlash(Toast::ERROR, $e->getMessage());

        } catch (\Throwable $e) {
            $this->logger->error('[PaymentBundle] Erro fatal na autorização.', [
                'exception' => $e,
                'workspace_profile' => $profile->getId(),
            ]);
            $this->addFlash(Toast::ERROR, 'Ocorreu um erro inesperado ao tentar iniciar a conexão.');
        }

        // Se o fluxo chegou aqui, algo falhou. Redireciona para o fallback.
        return $this->redirect($fallbackUrl);
    }

    /**
     * Callback do OAuth do Mercado Pago.
     */
    #[Route(path: '/callback', name: 'callback', methods: ['GET'])]
    public function callback(Request $request): Response
    {
        $returnUrl = $this->urlResolver->resolveRoute('settings.index', [
            'highlight' => 'payment_settings'
        ]);
        $profile = $this->workspace($this->wsProvider, $this->subProvider);

        try {
            $account = $this->connectService->handleAuthorizationCallback($request);

            if ($account) {
                $this->addFlash(Toast::SUCCESS, sprintf(
                    'Conta Mercado Pago conectada com sucesso: %s',
                    $account->getEmail()
                ));
            } else {
                $this->addFlash(Toast::ERROR, 'Não foi possível conectar sua conta Mercado Pago.');
            }

        } catch (UserFacingException $e) {
            $this->logger->warning('[PaymentBundle] Erro ao processar callback.', [
                'exception' => $e,
                'workspace_profile' => $profile->getId(),
            ]);
            $this->addFlash(Toast::ERROR, $e->getMessage());

        } catch (\Throwable $e) {
            $this->logger->error('[PaymentBundle] Erro fatal no callback.', [
                'exception' => $e,
                'workspace_profile' => $profile->getId(),
            ]);
            $this->addFlash(Toast::ERROR, 'Ocorreu um erro inesperado ao tentar conectar sua conta Mercado Pago.');
        }

        return $this->redirect($returnUrl);
    }

    #[Route(path: '/disconnect', name: 'disconnect', methods: ['POST'])]
    public function disconnectAccount(Request $request, PaymentConfigurationGuard $paymentGuard): Response 
    {
        // Url de retorno
        $returnUrl = $this->urlResolver->resolveRoute('settings.index', [
            'highlight' => 'payment_settings'
        ]);

        $profile = $this->workspace($this->wsProvider, $this->subProvider);
        $localAccount = $profile->getConnectedAccountByGateway(Gateway::MERCADOPAGO);
        if (!$localAccount) {
            $this->addFlash(Toast::WARNING, 'Nenhuma conta Mercado Pago conectada para desconectar.');
            return $this->redirect($returnUrl);
        }

        if ($paymentGuard->isFlowLocked($profile, PaymentFlow::ONLINE)) {
            $this->addFlash(Toast::ERROR, 'Não é possível desconectar a conta enquanto houver pedidos pendentes.');
            return $this->redirect($returnUrl);
        }

        $form = $this->createForm(MercadoPagoDisconnectType::class);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            try {
                $this->connectService->disconnectAccount($localAccount);
                $this->addFlash(Toast::SUCCESS, 'Conta Mercado Pago desconectada com sucesso.');
            } catch (UserFacingException $e) {
                $this->logger->warning('[PaymentBundle] Erro ao desconectar conta do Mercado Pago.', [
                    'exception' => $e,
                    'workspace_profile' => $profile->getId(),
                ]);
                $this->addFlash(Toast::ERROR, $e->getMessage());
            } catch (\Throwable $e) {
                $this->logger->error('[PaymentBundle] Erro fatal ao desconectar conta do Mercado Pago.', [
                    'exception' => $e,
                    'workspace_profile' => $profile->getId(),
                ]);
                $this->addFlash(Toast::ERROR, 'Ocorreu um erro inesperado ao tentar desconectar sua conta Mercado Pago.');
            }
        } else {
            $this->addFlash(Toast::ERROR, 'Formulário inválido ao tentar desconectar a conta Mercado Pago.');
        }

        return $this->redirect($returnUrl);
    }

    #[Route('/update-methods/{id}', name: 'update_methods', methods: ['POST'])]
    public function updateMethods(
        Request $request, 
        MercadoPagoConnectAccount $account,
        PaymentConfigurationGuard $guard
    ): Response {
        $profile = $account->getProfile();
        $returnUrl = $this->urlResolver->resolveRoute('settings.index', [
            'highlight' => 'payment_settings'
        ]);

        if ($guard->isFlowLocked($profile, PaymentFlow::ONLINE)) {
            $this->addFlash(Toast::ERROR, 'Não é possível alterar os métodos agora. Existem pedidos pendentes usando esta conta.');
            return $this->redirect($returnUrl);
        }

        // Estado inicial (Silent significa que este Gateway não oferece mais nada ao checkout)
        $wasAlreadySilent = !$account->isAllowPix() && 
                            !$account->isAllowCreditCard() && 
                            !$account->isAllowTicket();

        $gatewayConfig = $this->gatewayRegistry->get(Gateway::MERCADOPAGO->value);
        $form = $this->createForm(GatewayPaymentMethodsType::class, $account, [
            'gateway_config' => $gatewayConfig,
        ]);

        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $this->em->flush();

            // Novo estado após o flush
            $isSilentNow = !$account->isAllowPix() && 
                        !$account->isAllowCreditCard() && 
                        !$account->isAllowTicket();

            // Lógica de Desativação Atômica nas PaymentMethods
            // Se o lojista removeu a permissão no nível da CONTA, precisamos desligar
            if ($isSilentNow) {
                $settings = $profile->getPaymentMethods();
                
                if ($settings) {
                    $hasChanged = false;

                    // Se o Pix usava este gateway e agora não pode mais, desativamos
                    if ($settings->getPixOnlineGateway() === Gateway::MERCADOPAGO) {
                        $settings->setPixOnlineEnabled(false);
                        $hasChanged = true;
                    }
                    
                    if ($settings->getCardOnlineGateway() === Gateway::MERCADOPAGO) {
                        $settings->setCardOnlineEnabled(false);
                        $hasChanged = true;
                    }

                    if ($settings->getTicketOnlineGateway() === Gateway::MERCADOPAGO) {
                        $settings->setTicketOnlineEnabled(false);
                        $hasChanged = true;
                    }

                    if ($hasChanged) {
                        $this->em->flush();
                    }
                }
            }
            
            // Notificação de Mudança de Estado
            if ($isSilentNow && !$wasAlreadySilent) {
                $this->notificationService->notifyWorkspace(
                    $profile->getId(),
                    'Gateway Mercado Pago sem métodos ativos',
                    sprintf('A conta %s foi desativada para todos os métodos no checkout.', $account->getEmail()),
                    Notification::TYPE_WARNING,
                    $returnUrl
                );
            }
            
            $this->addFlash(Toast::SUCCESS, 'Preferências do Mercado Pago atualizadas.');
        }

        return $this->redirect($returnUrl);
    }
}
