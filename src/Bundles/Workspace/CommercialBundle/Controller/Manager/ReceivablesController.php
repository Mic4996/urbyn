<?php

namespace App\Bundles\Workspace\CommercialBundle\Controller\Manager;

use App\Bundles\PaymentBundle\Config\PaymentBundleGlobalConfig;
use App\Bundles\PaymentBundle\Config\PaymentGatewayRegistry;
use App\Bundles\PaymentBundle\Form\PixAccountType;
use App\Bundles\PaymentBundle\Service\Gateway\MercadoPago\Connect\MercadoPagoConnectService;
use App\Bundles\PaymentBundle\Service\Gateway\Stripe\ConnectAccountService;
use App\Bundles\PaymentBundle\Service\PixAccountService;
use App\Bundles\Workspace\Contracts\WorkspaceProfileInterface;
use App\Helper\SessionKeyStore;
use App\Support\UI\Toast;
use Psr\Log\LoggerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route(path: '/account-receivables', name: 'receivables.')]
#[IsGranted('COMMERCIAL_ACCOUNT_ACCESS')]
class ReceivablesController extends AbstractController
{
    public function __construct(
        private readonly ConnectAccountService $connectService,
        private readonly MercadoPagoConnectService $mercadoPagoConnectService,
        private readonly PixAccountService $pixAccountService,
        private readonly PaymentBundleGlobalConfig $globalConfig,
        private readonly LoggerInterface $logger,
        //private readonly SessionKeyStore $sessionStore,
    ) {
       // echo $sessionStore->get('mp_pkce');
    }

    #[Route(name: 'index', methods: ['GET', 'POST'])]
    public function index(WorkspaceProfileInterface $profile, Request $request, PaymentGatewayRegistry $gatewayRegistry): Response
    {
        $stripeAccount = $this->connectService->getAccount($profile);
        $mercadoPagoAccount = $this->mercadoPagoConnectService->getAccount($profile);

        $pixAccount = $profile->getPixAccount();
        $formPix = $this->createForm(PixAccountType::class, $pixAccount, [
            'disabled_form' => false,
        ]);
        $formPix->handleRequest($request);

        if ($formPix->isSubmitted()) {
            if($formPix->isValid()) {
                try {
                    $this->pixAccountService->savePixAccount($formPix->getData(), $profile);
                    $this->addFlash(Toast::SUCCESS, 'Configurações Pix salvas com sucesso!');
                    return $this->redirectToRoute('commercial_manager.receivables.index', [
                        'workspace_profile_id' => $profile->getId()
                    ]);
                } catch (\Exception $e) {
                    $this->addFlash(Toast::ERROR, 'Ocorreu um erro ao salvar as configurações Pix. Por favor, tente novamente.');
                    // Log the exception for debugging purposes
                    $this->logger->error('Erro ao salvar conta Pix: ' . $e->getMessage());
                }
            }else{
                // Obter o primeiro erro do formulário e exibe como Toast
                $errors = $formPix->getErrors(true);
                $firstError = $errors->current();
                $errorMessage = $firstError ? $firstError->getMessage() : 'Por favor, corrija os erros no formulário de conta Pix.';
                $this->addFlash(Toast::ERROR, $errorMessage);
            }
        }

        $gateways = [];

        foreach ($gatewayRegistry->getEnabledGateways() as $gateway) {
            if (!$gateway->isEnabled()) {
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

        return $this->render('@WorkspaceCommercial/account_receivables/index.html.twig', [
            'stripe_account' => $stripeAccount,
            'mercadopago_account' => $mercadoPagoAccount,
            'pix_account' => $pixAccount,
            'formPix' => $formPix->createView(),
            'gateways' => $gateways,
            'platform_fees' => [
                'percent' => $this->globalConfig->getPlatformFeePercent(),
                'fixed'   => $this->globalConfig->getPlatformFeeFixed(),
            ],
        ]);
    }
    
    /**
     * Endpoint de callback após o onboarding ser concluído ou cancelado/falhado.
     */
    #[Route(path: '/onboarding-stripe/return', name: 'onboarding_stripe.return_url', methods: ['GET'])]
    public function onboardingReturn(WorkspaceProfileInterface $profile): Response
    {
        if($this->isStripeAccountDetailsSubmitted($profile, true)){
            $this->addFlash(Toast::SUCCESS, 'Conta Stripe Connect configurada com sucesso!');
        }else {
            $this->addFlash(Toast::INFO, 'Sua conta Stripe está em processo de verificação. Por favor, aguarde alguns minutos.');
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
        $stripeAccount = $this->connectService->getAccount($profile);
        
        if (!$stripeAccount) {
            return false;
        }

        $accountToUse = $stripeAccount;

        // Verifica se o refresh é solicitado.
        if ($refresh) {
            // Atualiza o status da conta a partir do Stripe e usa a versão atualizada.
            // O método 'refreshAccount' deve retornar a conta atualizada.
            $accountToUse = $this->connectService->refreshAccount($stripeAccount);
        }
        
        // NOTA: Se $refresh for FALSE, usamos $stripeAccount (que é $accountToUse) com os dados locais.
        // Se $refresh for TRUE, usamos $refreshedAccount (que é $accountToUse).

        // Verifica a propriedade principal que indica a submissão dos detalhes.
        return $accountToUse->isDetailsSubmitted(); 
    }
    
}