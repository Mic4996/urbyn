<?php

namespace App\Bundles\Workspace\Commercial\Controller\Manager;

use App\Bundles\Core\Controller\Workspace\Trait\WorkspaceGuards;
use App\Bundles\Core\Entity\Workspace\WorkspaceProfile;
use App\Bundles\Core\Enum\Payment\PaymentFlow;
use App\Bundles\Core\Form\Workspace\WorkspaceProfileSettingsFormType;
use App\Bundles\Core\Traits\Http\HttpResponderTrait;
use App\Bundles\Core\Validator\Workspace\Guard\WorkspaceStateGuard;
use App\Bundles\PaymentBundle\Config\PaymentGatewayRegistry;
use App\Bundles\PaymentBundle\Contract\ConnectedAccountInterface;
use App\Bundles\PaymentBundle\Entity\PaymentMethods;
use App\Bundles\PaymentBundle\Enum\Gateway;
use App\Bundles\PaymentBundle\Event\BeforePaymentMethodsChangedEvent;
use App\Bundles\PaymentBundle\Form\GatewayPaymentMethodsType;
use App\Bundles\PaymentBundle\Form\MercadoPagoDisconnectType;
use App\Bundles\PaymentBundle\Form\PaymentMethodsType;
use App\Bundles\PaymentBundle\Form\SaveSecurityPinType;
use App\Bundles\PaymentBundle\Form\StripeConnectCancelType;
use App\Bundles\PaymentBundle\Form\StripeConnectDisconnectType;
use App\Bundles\PaymentBundle\Form\StripeConnectManualType;
use App\Bundles\PaymentBundle\Provider\GatewayConfigurationProvider;
use App\Bundles\PaymentBundle\Service\Gateway\MercadoPago\Connect\MercadoPagoConnectService;
use App\Bundles\PaymentBundle\Service\Gateway\Stripe\ConnectAccountService;
use App\Bundles\PaymentBundle\Service\PaymentConfigurationGuard;
use App\Bundles\Workspace\Commercial\Form\DeleteProfileType;
use App\Exception\UserFacingException;
use App\Provider\SubscriptionProvider;
use App\Provider\WorkspaceProfileProvider;
use App\Security\Voter\WorkspaceVoter;
use App\Support\UI\Toast;
use Doctrine\ORM\EntityManagerInterface;
use Psr\Log\LoggerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\EventDispatcher\EventDispatcherInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route(path: '/settings', name: 'settings.')]
#[IsGranted(WorkspaceVoter::ACCESS)]
class SettingsController extends AbstractController
{
    use WorkspaceGuards;
    use HttpResponderTrait;

    public function __construct(
        private readonly SubscriptionProvider $subProvider,
        private readonly WorkspaceProfileProvider $wsProvider,
        private readonly ConnectAccountService $connectService,
        private readonly MercadoPagoConnectService $mercadoPagoConnectService,
        private readonly GatewayConfigurationProvider $gatewayConfigProvider,
        private readonly EventDispatcherInterface $dispatcher,
        private readonly PaymentGatewayRegistry $gatewayRegistry,
        private readonly UrlGeneratorInterface $urlGenerator,
        private readonly LoggerInterface $logger
    ) {}

    #[Route(name: "index", methods: ["GET"])]
    public function index(EntityManagerInterface $em, PaymentConfigurationGuard $guard): Response
    {
        $profile = $this->workspace($this->wsProvider, $this->subProvider);
        
        $form = $this->createForm(WorkspaceProfileSettingsFormType::class, $profile);
        $formDelete = $this->createForm(DeleteProfileType::class, null, [
            'action' => $this->generateUrl('wpc.delete'),
        ]);

        // Garante que a entidade de métodos exista (Lazy Initialization)
        $paymentMethods = $profile->getPaymentMethods();
        if (!$paymentMethods) {
            $paymentMethods = new PaymentMethods();
            $paymentMethods->setProfile($profile);
            $em->persist($paymentMethods);
            $em->flush();
        }
        $formPaymentMethods = $this->createForm(PaymentMethodsType::class, $paymentMethods, [
            'profile' => $profile,
            'action' => $this->generateUrl('wpc.settings.update_payment_methods'),
            'method' => 'POST',
            'attr' => [
                'data-turbo' => 'false',
            ]
        ]);

        $access = $this->getGatewayAccess();
        $stripeAccount = $this->connectService->getAccount($profile);
        $mercadoPagoConnect = $this->mercadoPagoConnectService->getAccount($profile);

        $lockedFlows = [
            'online' => $guard->isFlowLocked($profile, PaymentFlow::ONLINE),
            'on_delivery' => $guard->isFlowLocked($profile, PaymentFlow::ON_DELIVERY),
        ];

        return $this->render('@wpc/settings.html.twig', [
            'stripe_account'      => $stripeAccount,
            'mercadopago_account' => $mercadoPagoConnect,
            'stripeConnectGatewayAccess' => $access[Gateway::STRIPE->value],
            'mercadopagoGatewayAccess' => $access[Gateway::MERCADOPAGO->value],
            'gateways'            => $this->gatewayConfigProvider->getActiveGatewaysData($this->getActiveGateways($access)),
            'platform_fees'       => $this->gatewayConfigProvider->getGlobalFees(),
            'formSettings' => $form->createView(),
            'formPaymentMethods' => $formPaymentMethods->createView(),
            'formDelete' => $formDelete->createView(),
            'lockedFlows' => $lockedFlows,
            'hasAnyLock' => in_array(true, $lockedFlows, true),
            ...$this->createStripeForms($access[Gateway::STRIPE->value]->isEnabled(), $stripeAccount->getAccountInterface()),
            ...$this->createMercadoPagoForms($access[Gateway::MERCADOPAGO->value]->isEnabled(), $mercadoPagoConnect->getAccountInterface()),
        ]);
    }

    #[Route(path: '/update-payment-methods', name: "update_payment_methods", methods: ["POST"])]
    public function updatePaymentMethods(Request $request, EntityManagerInterface $em): Response
    {
        $profile = $this->workspace($this->wsProvider, $this->subProvider);
        $access = $this->getGatewayAccess();

        if (!$access[Gateway::STRIPE->value]->isEnabled() && !$access[Gateway::MERCADOPAGO->value]->isEnabled()) {
            $this->addFlash(Toast::INFO, 'Recurso não disponível em sua assinatura.');
            return $this->redirectToRoute('wpc.index');
        }

        $paymentMethods = $profile->getPaymentMethods();

        if (!$paymentMethods) {
            $paymentMethods = new PaymentMethods();
            $paymentMethods->setProfile($profile);
            $em->persist($paymentMethods);
        }

        $form = $this->createForm(PaymentMethodsType::class, $paymentMethods, [
            'profile' => $profile,
            'action' => $this->generateUrl('wpc.settings.update_payment_methods'),
            'method' => 'POST',
            'attr' => [
                'data-turbo' => 'false',
            ]
        ]);

        $form->handleRequest($request);

        if ($form->isSubmitted()) {
            if ($form->isValid()) {
                try {

                    // Dispara a validação ANTES de salvar
                    $this->dispatcher->dispatch(
                        new BeforePaymentMethodsChangedEvent($paymentMethods),
                        BeforePaymentMethodsChangedEvent::NAME
                    );

                    $em->flush();

                    $this->addFlash(Toast::SUCCESS, 'Métodos de pagamento atualizados com sucesso!');
                } catch (UserFacingException $e) {
                    $this->addFlash(Toast::ERROR, $e->getMessage());
                } catch (\Throwable $e) {
                    $this->addFlash(Toast::ERROR, 'Erro ao processar alteração.');
                }
            } else {
                $errorMessage = $this->getFirstFormError($form);
                $this->addFlash(Toast::ERROR, $errorMessage ?? 'Erro ao atualizar os métodos de pagamento.');
            }
        }

        return $this->redirectToRoute('wpc.settings.index', [
            'highlight' => 'payment_settings'
        ]);
    }

    /**
     * Endpoint de callback após o onboarding ser concluído ou cancelado/falhado.
     */
    #[Route(path: '/onboarding-stripe/return', name: 'onboarding_stripe.return_url', methods: ['GET'])]
    public function onboardingReturn(): Response
    {
        $profile = $this->workspace($this->wsProvider, $this->subProvider);
        if ($this->isStripeAccountDetailsSubmitted($profile, true)) {
            $this->addFlash(Toast::SUCCESS, 'Conta Stripe Connect configurada com sucesso!');
        } else {
            $this->addFlash(Toast::WARNING, 'Sua conta Stripe está em processo de verificação ou requer informações adicionais. Verifique a seção Recebíveis.');
        }
        
        return $this->redirectToRoute('wpc.settings.index', [
            'highlight' => 'payment_settings'
        ]);
    }
    
    /**
     * Endpoint para quando o link de onboarding expira (refresh_url do Stripe).
     * O usuário não concluiu o processo, seja por expiração ou por ter clicado em 'voltar'.
     */
    #[Route(path: '/onboarding-stripe/refresh', name: 'onboarding_stripe.refresh_url', methods: ['GET'])]
    public function onboardingRefresh(): Response
    {
        // A mensagem de expiração/falha é a mais apropriada para a 'refresh_url'.
        $this->addFlash(Toast::WARNING, 'A sessão de configuração da sua conta Stripe expirou ou foi interrompida. Por favor, inicie o processo novamente.');
        return $this->redirectToRoute('wpc.settings.index', [
            'highlight' => 'payment_settings'
        ]);
    }

    /** * Verifica se os detalhes da conta Stripe foram submetidos.
     * Útil para determinar se o onboarding foi concluído.
     *
     * @param WorkspaceProfile $profile O perfil do Workspace.
     * @param bool $refresh Se TRUE, força a atualização dos dados da conta no Stripe antes de verificar.
     * @return bool
     */
    private function isStripeAccountDetailsSubmitted(WorkspaceProfile $profile, bool $refresh = false): bool
    {
        // Tenta obter a conta localmente.
        $stripeAccount = $profile->getConnectedAccountByGateway(Gateway::STRIPE);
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

    private function getGatewayAccess(): array 
    {
        return [
            Gateway::STRIPE->value => $this->subProvider->getFeatureAccess('stripe_connect_gateway'),
            Gateway::MERCADOPAGO->value => $this->subProvider->getFeatureAccess('mercadopago_gateway'),
        ];
    }

    private function getActiveGateways(array $access): array
    {
        $actives = [];
        if ($access[Gateway::STRIPE->value]->isEnabled()) $actives[] = Gateway::STRIPE->value;
        if ($access[Gateway::MERCADOPAGO->value]->isEnabled()) $actives[] = Gateway::MERCADOPAGO->value;
        return $actives;
    }

    private function createStripeForms(bool $enabled, ?ConnectedAccountInterface $account = null): array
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
                'attr' => [
                    'data-turbo' => 'false',
                ]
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
                    'return_url' => $this->generateUrl('wpc.settings.index', [
                        'highlight' => 'payment_settings'
                    ])
                ]),
                'gateway_config' => $stripeConfig,
                'block_prefix' => 'stripe_methods'
            ])->createView() : null,
        ];
    }

    private function createMercadoPagoForms(bool $enabled, ?ConnectedAccountInterface $account = null): array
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
                'attr' => [
                    'data-turbo' => 'false',
                ]
            ])->createView(),
            'mpMethodsForm' => $account ? $this->createForm(GatewayPaymentMethodsType::class, $account, [
                'action' => $this->generateUrl('payment_bundle.mercadopago_connect.update_methods', [
                    'id' => $account->getId(),
                    'return_url' => $this->generateUrl('wpc.settings.index', [
                        'highlight' => 'payment_settings'
                    ])
                ]),
                'gateway_config' => $mercadoPagoConfig,
                'block_prefix' => 'mp_methods',
            ])->createView() : null,
        ];
    }

    #[Route('/update', name: "update", methods: ["POST"])]
    public function update(Request $request, EntityManagerInterface $em, WorkspaceStateGuard $guard): Response
    {
        $profile = $this->workspace($this->wsProvider, $this->subProvider);
        $oldState = $profile->isActive();

        $form = $this->createForm(WorkspaceProfileSettingsFormType::class, $profile);
        $form->handleRequest($request);

        if ($form->isSubmitted()) {
            if ($form->isValid()) {
                try {
                    // Se o gestor tentou mudar o isActive
                    if ($profile->isActive() !== $oldState) {
                        $guard->toggleState($profile, $profile->isActive());
                    }
                    if ($profile->getOnboardingStatus() === 'pending') {
                        $profile->setOnboardingStatus('completed');
                    }
                    $em->flush();
                    $this->addFlash(Toast::SUCCESS, 'Configurações salvas com sucesso.');
                    return $this->redirectToRoute('wpc.settings.index');
                } catch (\DomainException $e) {
                    // Captura as mensagens dos validadores
                    $this->addFlash(Toast::WARNING, $e->getMessage());
                    // Fazemos o detach para não salvar a alteração no flush se houver erro
                    $em->refresh($profile); 
                } catch (\Exception $e) {
                    $this->addFlash(Toast::ERROR, 'Algo deu errado, não foi possível atualizar as configurações do perfil.');
                    $this->logger->error('Não foi possivel atualizar as configurações de um perfil.',[
                        'exception' => $e->getMessage()
                    ]);
                }
            }else{
                $errorMessage = $this->getFirstFormError($form);
                $this->addFlash(Toast::ERROR, $errorMessage ?? "Erro ao atualizar as configurações.");
            }
        }

        return $this->redirectToRoute('wpc.settings.index');
    }

}
