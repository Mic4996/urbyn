<?php

namespace App\Bundles\Workspace\CommercialBundle\Controller\Manager;

use App\Bundles\PaymentBundle\Config\PaymentBundleGlobalConfig;
use App\Bundles\PaymentBundle\Config\PaymentGatewayRegistry;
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
        private readonly PaymentBundleGlobalConfig $globalConfig,
        private readonly SubscriptionProvider $subscriptionProvider,
        private readonly LoggerInterface $logger
    ) {
    }

    #[Route(name: 'index', methods: ['GET', 'POST'])]
    public function index(WorkspaceProfileInterface $profile, PaymentGatewayRegistry $gatewayRegistry): Response
    {
        $stripeConnectGatewayAccess = $this->subscriptionProvider->getFeatureAccess('stripe_connect_gateway');
        $mercadopagoGatewayAccess = $this->subscriptionProvider->getFeatureAccess('mercadopago_gateway');

        if(!$stripeConnectGatewayAccess->isEnabled() && !$mercadopagoGatewayAccess->isEnabled()){
            $this->addFlash(Toast::INFO, 'Recurso de recebimentos por gateway não disponível em sua assinatura.');
            return $this->redirectToRoute('commercial_manager.profile.index', [
                'workspace_profile_id' => $profile->getId()
            ]);
        }

        $stripeAccount = $this->connectService->getAccount($profile);
        $mercadoPagoAccount = $this->mercadoPagoConnectService->getAccount($profile);

        $gateways = [];

        foreach ($gatewayRegistry->getEnabledGateways() as $gateway) {
            if (!$gateway->isEnabled()) {
                continue;
            }

            if ($gateway->getGatewayName() === 'mercadopago' && !$mercadopagoGatewayAccess->isEnabled()) {
                continue;
            }else if ($gateway->getGatewayName() === 'stripe' && !$stripeConnectGatewayAccess->isEnabled()) {
                continue;
            }

            $methods = [];

            if ($gateway->isCreditCardEnabled()) {
                $methods[] = [
                    'name' => 'Cartão de Crédito',
                    'percentage' => $gateway->getCreditCardPercentageFee(),
                    'fixed' => $gateway->getCreditCardFixedFee(),
                    'international_extra' => $gateway->getCreditCardInternationalExtra(),
                ];
            }

            if ($gateway->isPixEnabled()) {
                $methods[] = [
                    'name' => 'Pix',
                    'percentage' => $gateway->getPixPercentageFee(),
                    'fixed' => $gateway->getPixFixedFee(),
                    'international_extra' => null,
                ];
            }

            $gateways[] = [
                'display_name' => $gateway->getDisplayName(),
                'methods' => $methods,
            ];
        }

        // Verifica se o perfil tem email de contato cadastrado.
        $isDefinedEmail = $profile->getContact()?->getEmail() !== null;

        return $this->render('@WorkspaceCommercial/account_receivables/index.html.twig', [
            'stripe_account' => $stripeAccount,
            'mercadopago_account' => $mercadoPagoAccount,
            'stripeConnectGatewayAccess' => $stripeConnectGatewayAccess,
            'mercadopagoGatewayAccess' => $mercadopagoGatewayAccess,
            'gateways' => $gateways,
            'isDefinedEmail' => $isDefinedEmail,
            'platform_fees' => [
                'percent' => $this->globalConfig->getPlatformFeePercent(),
                'fixed'   => $this->globalConfig->getPlatformFeeFixed(),
            ],
        ]);
    }

    #[Route(path: '/account-stripe/refresh', name: 'account_stripe_refresh', methods: ['GET'])]
    public function accountStripeRefresh(WorkspaceProfileInterface $profile): Response {
        $redirectParams = ['workspace_profile_id' => $profile->getId()];

        $localAccount = $profile->getStripeConnectAccount();
        if (!$localAccount) {
            $this->addFlash(Toast::WARNING, 'Você precisa primeiro iniciar a conexão com sua conta Stripe.');
            return $this->redirectToRoute('commercial_manager.receivables.index', $redirectParams);
        }

        try {
            $wasUpdated = $this->connectService->syncAccountStatus($localAccount);
            
            if ($wasUpdated) {
                $this->addFlash(Toast::SUCCESS, 'Conta Stripe atualizada com sucesso! Verifique seu novo status.');
            } else {
                $this->addFlash(Toast::INFO, 'Sua conta Stripe já está atualizada!');
            }
        } catch (\Throwable $e) {
            $this->logger->error('[StripeRefresh] Falha ao sincronizar conta', ['error' => $e->getMessage()]);
            // Mensagem de erro mais apropriada
            $this->addFlash(Toast::ERROR, 'Não foi possível comunicar com o Stripe. Tente novamente.');
        }

        return $this->redirectToRoute('commercial_manager.receivables.index', $redirectParams);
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