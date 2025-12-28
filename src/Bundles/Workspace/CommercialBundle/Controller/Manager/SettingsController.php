<?php

namespace App\Bundles\Workspace\CommercialBundle\Controller\Manager;

use App\Bundles\PaymentBundle\Builder\PaymentMethodSettingsBuilder;
use App\Bundles\PaymentBundle\Enum\Gateway;
use App\Bundles\PaymentBundle\Provider\GatewayConfigurationProvider;
use App\Bundles\Workspace\CommercialBundle\Form\ProfileSettingsFormType;
use App\Bundles\Workspace\CommercialBundle\Service\BusinessProfile\CommercialSettingsService;
use App\Bundles\Workspace\Contracts\WorkspaceProfileInterface;
use App\Exception\UserFacingException;
use App\Provider\SubscriptionProvider;
use App\Support\UI\Toast;
use Psr\Log\LoggerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route(path: '/settings', name: 'settings.')]
#[IsGranted('WORKSPACE_ACCESS')]
class SettingsController extends AbstractController
{
    public function __construct(
        private readonly SubscriptionProvider $subscriptionProvider,
        private readonly PaymentMethodSettingsBuilder $paymentMethodSettingsBuilder,
        private readonly UrlGeneratorInterface $urlGenerator,
        private readonly CommercialSettingsService $settingsService,
        private readonly GatewayConfigurationProvider $gatewayConfigProvider,
        private readonly LoggerInterface $logger
    ) {}

    #[Route(name: "index", methods: ["GET"])]
    public function index(WorkspaceProfileInterface $profile): Response
    {
        // Criação dos formulários
        $formSettings = $this->createFormSettings($profile, ['isActive']);
        $formPaymentMethods = $this->createFormPaymentMethods($profile);

        return $this->render('@WorkspaceCommercial/settings.html.twig', [
            'formSettings' => $formSettings->createView(),
            'formPaymentMethods' => $formPaymentMethods->createView()
        ]);
    }

    #[Route('/update', name: "update", methods: ["POST"])]
    public function update(WorkspaceProfileInterface $profile, Request $request): Response
    {
        $visibleFields = ['isActive'];
        $formSettings = $this->createFormSettings($profile, $visibleFields);
        $formSettings->handleRequest($request);

        if ($formSettings->isSubmitted()) {
            if ($formSettings->isValid()) {

                try {
                    $settings = $profile->getSettings();
                    $this->settingsService->updateSettings(
                        $formSettings, $profile,
                        $settings,
                        ['visible_fields' => $visibleFields]
                    );
                    
                    $this->addFlash(Toast::SUCCESS, 'Configurações salvas com sucesso.');
                    
                    return $this->redirectToRoute('commercial_manager.settings.index', [
                        'workspace_profile_id' => $profile->getId()
                    ]);
                
                } catch (UserFacingException $ufe) {
                    $this->addFlash(Toast::WARNING, $ufe->getMessage());
                } catch (\Throwable $th) {
                    $this->addFlash(Toast::ERROR, 'Algo deu errado, não foi possível atualizar as configurações do perfil.');
                    $this->logger->error('Não foi possivel atualizar as configurações de um perfil.',[
                        'error' => $th->getMessage()
                    ]);
                }

            }else{
                $errors = $formSettings->getErrors(true);
                $firstError = $errors->current();
                $errorMessage = $firstError ? $firstError->getMessage() : 'O formulário contém erros.';
                $this->addFlash(Toast::ERROR, $errorMessage);
            }
        }

        return $this->redirectToRoute('commercial_manager.settings.index', [
            'workspace_profile_id' => $profile->getId()
        ]);
    }

    /**
     * Cria o formulário de configurações do perfil comercial.
     * @param WorkspaceProfileInterface $profile O perfil comercial.
     */
    private function createFormSettings(WorkspaceProfileInterface $profile, array $visibleFields = []): FormInterface
    {
        $settings = $profile->getSettings();
        $formOptions = [
            'visible_fields' => $visibleFields,
            'commercial_account' => $profile,
            'disabled' => $this->subscriptionProvider->isConfigurationBlocked()
        ];

        // Criação do formulário
        $form = $this->createForm(ProfileSettingsFormType::class, $settings, $formOptions);
        return $form;
    }

    private function createFormPaymentMethods(WorkspaceProfileInterface $profile): FormInterface
    {
        // Criação do formulário
        $urlConfigureGateway = $this->urlGenerator->generate(
            'commercial_manager.receivables.index',
            ['workspace_profile_id' => $profile->getId()]
        );
        $activeGateways = $this->gatewayConfigProvider->getActiveGatewaysData([Gateway::STRIPE->value, Gateway::MERCADOPAGO->value]);
        $choices = [];
        $disabledChoices = [];

        // Verificação de saúde das contas
        $stripeReady = $profile->getStripeConnectAccount()?->isFullyEnabled() ?? false;
        $mercadopagoReady = $profile->getMercadoPagoConnectAccount()?->isFullyEnabled() ?? false;

        foreach ($activeGateways as $g) {
            $technicalName = strtolower($g['gateway']);
            $choices[$g['display_name']] = $technicalName;

            // Se o gateway for stripe e não estiver pronto, ou mercadopago e não pronto...
            if ($technicalName === Gateway::STRIPE->value && !$stripeReady) {
                $disabledChoices[] = $technicalName;
            } elseif ($technicalName === Gateway::MERCADOPAGO->value && !$mercadopagoReady) {
                $disabledChoices[] = $technicalName;
            }
        }
        
        $formOptions = $this->paymentMethodSettingsBuilder->buildOptions(
            $this->subscriptionProvider->isConfigurationBlocked(),
            $choices,
            $disabledChoices,
            $urlConfigureGateway
        );
        $form = $this->paymentMethodSettingsBuilder->buildForm($profile, $formOptions);
        return $form;
    }

    #[Route("/absence-message", name: "absence_message", methods: ["POST", "GET"])]
    public function absenceMessage(WorkspaceProfileInterface $profile, Request $request): Response
    {
        $visibleFields = ['absenceMessage'];
        $formSettings = $this->createFormSettings($profile, $visibleFields);
        $formSettings->handleRequest($request);

        if ($formSettings->isSubmitted() && $formSettings->isValid()) {
            try {
                $settings = $profile->getSettings();
                $this->settingsService->updateSettings(
                    $formSettings,
                    $profile,
                    $settings,
                    ['visible_fields' => $visibleFields]
                );

                $this->addFlash(Toast::SUCCESS, 'Mensagem de ausência alterada com sucesso.');

                return $this->redirectToRoute('commercial_manager.settings.absence_message', [
                    'workspace_profile_id' => $profile->getId()
                ]);
            } catch (\Throwable $th) {
                $this->addFlash(Toast::ERROR, 'Algo deu errado, não foi possível atualizar a mensagem de ausência.');
                $this->logger->error('Não foi possível atualizar a mensagem de ausência de um perfil.', [
                    'error' => $th->getMessage()
                ]);
            }
        }
        
        return $this->render('@WorkspaceCommercial/absence_message.html.twig', [
            'formSettings' => $formSettings->createView()
        ]);
    }
}
