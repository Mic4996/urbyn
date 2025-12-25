<?php

namespace App\Bundles\Workspace\CommercialBundle\Controller\Manager;

use App\Bundles\PaymentBundle\Form\MercadoPagoDisconnectType;
use App\Bundles\PaymentBundle\Form\SaveSecurityPinType;
use App\Bundles\PaymentBundle\Form\StripeConnectCancelType;
use App\Bundles\PaymentBundle\Form\StripeConnectDisconnectType;
use App\Bundles\PaymentBundle\Form\StripeConnectManualType;
use App\Bundles\PaymentBundle\Provider\GatewayConfigurationProvider;
use App\Bundles\PaymentBundle\Service\Gateway\MercadoPago\Connect\MercadoPagoConnectService;
use App\Bundles\PaymentBundle\Service\Gateway\Stripe\ConnectAccountService;
use App\Bundles\Workspace\Contracts\WorkspaceProfileInterface;
use App\Provider\SubscriptionProvider;
use App\Support\UI\Toast;
use Psr\Log\LoggerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route(path: '/account-receivables', name: 'receivables.')]
#[IsGranted('WORKSPACE_ACCESS')]
class ReceivablesController extends AbstractController
{
    public function __construct(
        private readonly ConnectAccountService $connectService,
        private readonly MercadoPagoConnectService $mercadoPagoConnectService,
        private readonly SubscriptionProvider $subscriptionProvider,
        private readonly GatewayConfigurationProvider $gatewayConfigProvider,
        private readonly LoggerInterface $logger
    ) {
    }

    #[Route(name: 'index', methods: ['GET', 'POST'])]
    public function index(WorkspaceProfileInterface $profile): Response
    {
        $access = $this->getGatewayAccess();
        
        if (!$access['stripe']->isEnabled() && !$access['mercadopago']->isEnabled()) {
            $this->addFlash(Toast::INFO, 'Recurso não disponível em sua assinatura.');
            return $this->redirectToRoute('commercial_manager.profile.index', ['workspace_profile_id' => $profile->getId()]);
        }

        return $this->render('@WorkspaceCommercial/account_receivables/index.html.twig', [
            'stripe_account'      => $this->connectService->getAccount($profile),
            'mercadopago_account' => $this->mercadoPagoConnectService->getAccount($profile),
            'stripeConnectGatewayAccess' => $access['stripe'],
            'mercadopagoGatewayAccess' => $access['mercadopago'],
            'gateways'            => $this->gatewayConfigProvider->getActiveGatewaysData($this->getActiveGateways($access)),
            'platform_fees'       => $this->gatewayConfigProvider->getGlobalFees(),
            'isDefinedEmail'      => $profile->getContact()?->getEmail() !== null,
            // Centralizamos os formulários em um método privado ou serviço
            ...$this->createStripeForms($access['stripe']->isEnabled()),
            ...$this->createMercadoPagoForms($access['mercadopago']->isEnabled()),
        ]);
    }

    private function getGatewayAccess(): array 
    {
        return [
            'stripe' => $this->subscriptionProvider->getFeatureAccess('stripe_connect_gateway'),
            'mercadopago' => $this->subscriptionProvider->getFeatureAccess('mercadopago_gateway'),
        ];
    }

    private function getActiveGateways(array $access): array
    {
        $actives = [];
        if ($access['stripe']->isEnabled()) $actives[] = 'stripe';
        if ($access['mercadopago']->isEnabled()) $actives[] = 'mercadopago';
        return $actives;
    }

    private function createStripeForms(bool $enabled): array
    {
        if (!$enabled) {
            return ['connectForm' => null, 'disconnectForm' => null, 'cancelOnboardingForm' => null, 'savePinForm' => null];
        }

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
        ];
    }

    private function createMercadoPagoForms(bool $enabled): array
    {
        if (!$enabled) {
            return ['mpDisconnectForm' => null];
        }

        return [
            'mpDisconnectForm' => $this->createForm(MercadoPagoDisconnectType::class, null, [
                'action' => $this->generateUrl('payment_bundle.mercadopago_connect.disconnect'),
                'method' => 'POST',
            ])->createView(),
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
        
        return $this->redirectToRoute('commercial_manager.receivables.index', [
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
        
        return $this->redirectToRoute('commercial_manager.receivables.index', [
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