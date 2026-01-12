<?php

namespace App\Bundles\Workspace\CommercialBundle\Controller\Manager;

use App\Bundles\PaymentBundle\Config\PaymentGatewayRegistry;
use App\Bundles\PaymentBundle\Contract\ConnectedAccountInterface;
use App\Bundles\PaymentBundle\Enum\Gateway;
use App\Bundles\PaymentBundle\Form\GatewayPaymentMethodsType;
use App\Bundles\PaymentBundle\Form\MercadoPagoDisconnectType;
use App\Bundles\PaymentBundle\Form\SaveSecurityPinType;
use App\Bundles\PaymentBundle\Form\StripeConnectCancelType;
use App\Bundles\PaymentBundle\Form\StripeConnectDisconnectType;
use App\Bundles\PaymentBundle\Form\StripeConnectManualType;
use App\Bundles\PaymentBundle\Provider\GatewayConfigurationProvider;
use App\Bundles\PaymentBundle\Service\Gateway\MercadoPago\Connect\MercadoPagoConnectService;
use App\Bundles\PaymentBundle\Service\Gateway\Stripe\ConnectAccountService;
use App\Bundles\PaymentBundle\Service\PaymentConfigurationGuard;
use App\Bundles\Workspace\Contracts\WorkspaceProfileInterface;
use App\Provider\SubscriptionProvider;
use App\Security\Voter\GatewayAccessVoter;
use App\Support\UI\Toast;
use Doctrine\ORM\EntityManagerInterface;
use Psr\Log\LoggerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route(path: '/account-gateway', name: 'gateway.')]
#[IsGranted('WORKSPACE_ACCESS')]
#[IsGranted(GatewayAccessVoter::ACCESS)]
class GatewayController extends AbstractController
{
    public function __construct(
        private readonly ConnectAccountService $connectService,
        private readonly MercadoPagoConnectService $mercadoPagoConnectService,
        private readonly SubscriptionProvider $subscriptionProvider,
        private readonly GatewayConfigurationProvider $gatewayConfigProvider,
        private readonly PaymentGatewayRegistry $gatewayRegistry,
        private readonly EntityManagerInterface $em,
        private readonly LoggerInterface $logger
    ) {
    }

    #[Route(name: 'index', methods: ['GET', 'POST'])]
    public function index(WorkspaceProfileInterface $profile, Request $request, PaymentConfigurationGuard $paymentGuard): Response
    {
        $access = $this->getGatewayAccess();
        
        if (!$access[Gateway::STRIPE->value]->isEnabled() && !$access[Gateway::MERCADOPAGO->value]->isEnabled()) {
            $this->addFlash(Toast::INFO, 'Recurso não disponível em sua assinatura.');
            return $this->redirectToRoute('commercial_manager.profile.index', ['workspace_profile_id' => $profile->getId()]);
        }

        // Obter param da url que permite mudar de preferredGateway
        $changePreferredGateway = $request->query->getBoolean('change_preferred_gateway');
        if ($changePreferredGateway && $paymentGuard->isConfigurationLocked($profile)) {
            $this->addFlash(Toast::WARNING, 'Não é possível alterar o gateway preferido enquanto houver pedidos pendentes.');
            return $this->redirectToRoute('commercial_manager.gateway.index', [
                'workspace_profile_id' => $profile->getId()
            ]);
        }

        $stripeAccount = $this->connectService->getAccount($profile);
        $mercadoPagoConnect = $this->mercadoPagoConnectService->getAccount($profile);

        return $this->render('@WorkspaceCommercial/account_gateway/index.html.twig', [
            'stripe_account'      => $stripeAccount,
            'mercadopago_account' => $mercadoPagoConnect,
            'stripeConnectGatewayAccess' => $access[Gateway::STRIPE->value],
            'mercadopagoGatewayAccess' => $access[Gateway::MERCADOPAGO->value],
            'preferredGateway' => $profile->getPreferredGateway(),
            'changePreferredGateway' => $changePreferredGateway,
            'gateways'            => $this->gatewayConfigProvider->getActiveGatewaysData($this->getActiveGateways($access)),
            'platform_fees'       => $this->gatewayConfigProvider->getGlobalFees(),
            'isDefinedEmail'      => $profile->getContact()?->getEmail() !== null,
            // Centralizamos os formulários em um método privado ou serviço
            ...$this->createStripeForms($access[Gateway::STRIPE->value]->isEnabled(), $profile, $stripeAccount->getAccountInterface()),
            ...$this->createMercadoPagoForms($access[Gateway::MERCADOPAGO->value]->isEnabled(), $profile, $mercadoPagoConnect->getAccountInterface()),
        ]);
    }

    #[Route(path: '/select-gateway/{gateway}', name: 'select_gateway', methods: ['POST'])]
    public function selectGateway(WorkspaceProfileInterface $profile, Gateway $gateway, PaymentConfigurationGuard $paymentGuard): Response
    {
        // Verificar se o gateway solicitado esta disponivel
        $access = $this->getGatewayAccess();
        if (!$access[$gateway->value]->isEnabled()) {
            $this->addFlash(Toast::ERROR, "O gateway {$gateway->getLabel()} não está disponível para sua assinatura.");
            return $this->redirectToRoute('commercial_manager.gateway.index', [
                'workspace_profile_id' => $profile->getId()
            ]);
        }

        // Verificar se a alteração está bloqueada
        if ($paymentGuard->isConfigurationLocked($profile)) {
            $this->addFlash(Toast::WARNING, 'Não é possível alterar o gateway preferido enquanto houver pedidos pendentes.');
            return $this->redirectToRoute('commercial_manager.gateway.index', [
                'workspace_profile_id' => $profile->getId()
            ]);
        }
        
        $profile->setPreferredGateway($gateway);
        $this->em->flush();

        $this->addFlash(Toast::SUCCESS, "Você selecionou o {$gateway->getLabel()} como seu provedor principal.");

        return $this->redirectToRoute('commercial_manager.gateway.index', [
            'workspace_profile_id' => $profile->getId()
        ]);
    }

    private function getGatewayAccess(): array 
    {
        return [
            Gateway::STRIPE->value => $this->subscriptionProvider->getFeatureAccess('stripe_connect_gateway'),
            Gateway::MERCADOPAGO->value => $this->subscriptionProvider->getFeatureAccess('mercadopago_gateway'),
        ];
    }

    private function getActiveGateways(array $access): array
    {
        $actives = [];
        if ($access[Gateway::STRIPE->value]->isEnabled()) $actives[] = Gateway::STRIPE->value;
        if ($access[Gateway::MERCADOPAGO->value]->isEnabled()) $actives[] = Gateway::MERCADOPAGO->value;
        return $actives;
    }

    private function createStripeForms(bool $enabled, WorkspaceProfileInterface $profile, ?ConnectedAccountInterface $account = null): array
    {

        if (!$enabled) {
            return [
                'connectForm' => null, 
                'disconnectForm' => null, 
                'cancelOnboardingForm' => null, 
                'savePinForm' => null,
                'stripeMethodsForm' => null
            ];
        }

        // Busca a config do Stripe no Registry
        $stripeConfig = $this->gatewayRegistry->get(Gateway::STRIPE->value);

        return [
            'connectForm' => $this->createForm(StripeConnectManualType::class, null, [
                'action' => $this->generateUrl('payment_bundle.stripe_connect.manual_connect'),
                'require_account_id' => true,
            ])->createView(),
            'disconnectForm' => $this->createForm(StripeConnectDisconnectType::class, null, [
                'action' => $this->generateUrl('payment_bundle.stripe_connect.disconnect'),
            ])->createView(),
            'cancelOnboardingForm' => $this->createForm(StripeConnectCancelType::class, null, [
                'action' => $this->generateUrl('payment_bundle.stripe_connect.cancel_onboarding'),
            ])->createView(),
            'savePinForm' => $this->createForm(SaveSecurityPinType::class, null, [
                'action' => $this->generateUrl('payment_bundle.stripe_connect.save_security_pin'),
            ])->createView(),
            'stripeMethodsForm' => $account ? $this->createForm(GatewayPaymentMethodsType::class, $account, [
                'action' => $this->generateUrl('payment_bundle.stripe_connect.update_methods', [
                    'id' => $account->getId(),
                    'return_url' => $this->generateUrl('commercial_manager.gateway.index', [
                        'workspace_profile_id' => $profile->getId(),
                    ])
                ]),
                'gateway_config' => $stripeConfig,
            ])->createView() : null,
        ];
    }

    private function createMercadoPagoForms(bool $enabled, WorkspaceProfileInterface $profile, ?ConnectedAccountInterface $account = null): array
    {
        if (!$enabled) {
            return ['mpDisconnectForm' => null, 'mpMethodsForm' => null];
        }

        // Busca a config do Mercado Pago no Registry
        $mercadoPagoConfig = $this->gatewayRegistry->get(Gateway::MERCADOPAGO->value);

        return [
            'mpDisconnectForm' => $this->createForm(MercadoPagoDisconnectType::class, null, [
                'action' => $this->generateUrl('payment_bundle.mercadopago_connect.disconnect'),
                'method' => 'POST',
            ])->createView(),
            'mpMethodsForm' => $account ? $this->createForm(GatewayPaymentMethodsType::class, $account, [
                'action' => $this->generateUrl('payment_bundle.mercadopago_connect.update_methods', [
                    'id' => $account->getId(),
                    'return_url' => $this->generateUrl('commercial_manager.gateway.index', [
                        'workspace_profile_id' => $profile->getId(),
                    ])
                ]),
                'gateway_config' => $mercadoPagoConfig,
            ])->createView() : null,
        ];
    }
    
    /**
     * Endpoint de callback após o onboarding ser concluído ou cancelado/falhado.
     */
    #[Route(path: '/onboarding-stripe/return', name: 'onboarding_stripe.return_url', methods: ['GET'])]
    public function onboardingReturn(WorkspaceProfileInterface $profile): Response
    {
        if ($this->isStripeAccountDetailsSubmitted($profile, true)) {
            $this->addFlash(Toast::SUCCESS, 'Conta Stripe Connect configurada com sucesso!');
        } else {
            $this->addFlash(Toast::WARNING, 'Sua conta Stripe está em processo de verificação ou requer informações adicionais. Verifique a seção Recebíveis.');
        }
        
        return $this->redirectToRoute('commercial_manager.gateway.index', [
            'workspace_profile_id' => $profile->getId(),
        ]);
    }
    
    /**
     * Endpoint para quando o link de onboarding expira (refresh_url do Stripe).
     * O usuário não concluiu o processo, seja por expiração ou por ter clicado em 'voltar'.
     */
    #[Route(path: '/onboarding-stripe/refresh', name: 'onboarding_stripe.refresh_url', methods: ['GET'])]
    public function onboardingRefresh(WorkspaceProfileInterface $profile): Response
    {
        // A mensagem de expiração/falha é a mais apropriada para a 'refresh_url'.
        $this->addFlash(Toast::WARNING, 'A sessão de configuração da sua conta Stripe expirou ou foi interrompida. Por favor, inicie o processo novamente.');
        
        return $this->redirectToRoute('commercial_manager.gateway.index', [
            'workspace_profile_id' => $profile->getId(),
        ]);
    }

    /** * Verifica se os detalhes da conta Stripe foram submetidos.
     * Útil para determinar se o onboarding foi concluído.
     *
     * @param WorkspaceProfileInterface $profile O perfil do Workspace.
     * @param bool $refresh Se TRUE, força a atualização dos dados da conta no Stripe antes de verificar.
     * @return bool
     */
    private function isStripeAccountDetailsSubmitted(WorkspaceProfileInterface $profile, bool $refresh = false): bool
    {
        // Tenta obter a conta localmente.
        $stripeAccount = $profile->getStripeConnectAccount();
        if (!$stripeAccount) {
            return false;
        }

        // Se o refresh for solicitado, sincroniza o status no Service.
        if ($refresh) {
            try {
                // Usa o novo método de sincronização que atualiza a entidade local no DB.
                $this->connectService->syncAccountStatus($stripeAccount);
            } catch (\Throwable $e) {
                $this->logger->error('[OnboardingReturn] Falha ao sincronizar conta Stripe no return_url', [
                    'error' => $e->getMessage(),
                    'profile_id' => $profile->getId()
                ]);
                // Em caso de falha na comunicação, assume o status anterior
                return $stripeAccount->isDetailsSubmitted();
            }
        }
        
        // Verifica a propriedade principal que indica a submissão dos detalhes.
        return $stripeAccount->isDetailsSubmitted(); 
    }
    
}