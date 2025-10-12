<?php

namespace App\Bundles\Workspace\CommercialBundle\Builder;

use App\Builder\Contracts\PageBuilderInterface;
use App\Bundles\PaymentBundle\Form\PaymentMethodSettingType;
use App\Bundles\PaymentBundle\Form\PixAccountType;
use App\Bundles\Workspace\CommercialBundle\Entity\CommercialAccount;
use App\Bundles\Workspace\CommercialBundle\Form\ProfileSettingsFormType;
use App\Bundles\Workspace\CommercialBundle\Service\BusinessProfile\CommercialSettingsService;
use App\Provider\SubscriptionProvider;
use App\Support\UI\Toast;
use Symfony\Component\Form\FormFactoryInterface;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\Session\Flash\FlashBagInterface;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Twig\Environment;
use LogicException;
use Psr\Log\LoggerInterface;

class ProfileSettingsPageBuilder implements PageBuilderInterface
{
    private const ROUTE_SETTINGS = 'commercial_manager.settings.index';
    private const ROUTE_ABSENCE_MESSAGE = 'commercial_manager.settings.absence_message';

    public function __construct(
        private readonly SubscriptionProvider $subscriptionProvider,
        private readonly CommercialSettingsService $settingsService,
        private readonly FlashBagInterface $flashBag,
        private readonly UrlGeneratorInterface $urlGenerator,
        private readonly FormFactoryInterface $formFactory,
        private readonly LoggerInterface $logger,
        private readonly Environment $twig
    ) {}

    public function build(Request $request, array $options = []): Response
    {
        // Validação inicial e configuração
        if (!isset($options['template']) || !isset($options['visible_fields']) || !isset($options['commercial_account'])) {
            throw new LogicException('As opções "template" e "visible_fields" são obrigatórias.');
        }

        /** @var CommercialAccount $commercialAccount */
        $commercialAccount = $options['commercial_account'];
        $settings = $commercialAccount->getSettings();

        $isBlocked = $this->subscriptionProvider->isConfigurationBlocked();
        $isAbsenceMessageForm = in_array('absenceMessage', $options['visible_fields']);
        
        $formOptions = [
            'visible_fields' => $options['visible_fields'],
            'disabled' => $isBlocked,
            'commercial_account' => $commercialAccount
        ];

        // Criação e processamento do formulário
        $form = $this->formFactory->create(ProfileSettingsFormType::class, $settings, $formOptions);
        $form->handleRequest($request);

        // Lógica de submissão do formulário
        if (!$isBlocked && $form->isSubmitted() && $form->isValid()) {
            try {
                $this->settingsService->updateSettings(
                    $form,
                    $commercialAccount,
                    $settings,
                    $options
                );
                
                $successMessage = $isAbsenceMessageForm 
                    ? 'Mensagem de ausência alterada com sucesso.'
                    : 'Configurações salvas com sucesso.';
                
                $redirectRoute = $isAbsenceMessageForm 
                    ? self::ROUTE_ABSENCE_MESSAGE
                    : self::ROUTE_SETTINGS;
                
                $this->flashBag->add(Toast::SUCCESS, $successMessage);
                
                return new RedirectResponse($this->urlGenerator->generate($redirectRoute, [
                    'workspace_profile_id' => $commercialAccount->getId()
                ]));
            
            } catch (\Throwable $th) {
                $this->flashBag->add(Toast::ERROR, 'Algo deu errado, não foi possível atualizar as configurações do perfil.');
                $this->logger->error('Não foi possivel atualizar as configurações de um perfil.',[
                    'error' => $th->getMessage()
                ]);
            }
        }

        // Urls
        $urlConfigureGateway = $this->urlGenerator->generate(
            'commercial_manager.receivables.index',
            ['workspace_profile_id' => $commercialAccount->getId()]
        );
        $urlConfigurePix = $this->urlGenerator->generate(
            'commercial_manager.receivables.index',
            ['workspace_profile_id' => $commercialAccount->getId()]
        );

        $stripeGatewayEnabled = $commercialAccount->getStripeConnectAccount()?->isFullyEnabled() ?? false;
        $pixManualEnabled = $commercialAccount->getPixAccount()?->isPixEnabled() ?? false;
        $paymentMethodsOptions = [
            'disabled_form' => $isBlocked,
            'stripe_gateway_enabled' => $stripeGatewayEnabled,
            'url_configure_gateway' => $urlConfigureGateway,
            'url_configure_pix' => $urlConfigurePix,
            'pix_manual_enabled' => $pixManualEnabled,
        ];
        $formPaymentMethods = $this->formFactory->create(PaymentMethodSettingType::class, $commercialAccount->getPaymentMethodSetting(), $paymentMethodsOptions);
        $formPaymentMethods->handleRequest($request);

        if (!$isBlocked && $formPaymentMethods->isSubmitted() && $formPaymentMethods->isValid()) {
            try {
                /* $this->settingsService->updatePaymentMethodSettings(
                    $formPaymentMethods,
                    $commercialAccount,
                    $commercialAccount->getPaymentMethodSetting()
                ); */

                $this->flashBag->add(Toast::SUCCESS, 'Configurações de métodos de pagamento salvas com sucesso.');

                return new RedirectResponse($this->urlGenerator->generate(self::ROUTE_SETTINGS, [
                    'workspace_profile_id' => $commercialAccount->getId()
                ]));

            } catch (\Throwable $th) {
                $this->flashBag->add(Toast::ERROR, 'Algo deu errado, não foi possível atualizar as configurações de métodos de pagamento.');
                $this->logger->error('Não foi possivel atualizar as configurações de métodos de pagamento de um perfil.',[
                    'error' => $th->getMessage()
                ]);
            }
        }

        // Renderização do template
        return new Response(
            $this->twig->render($options['template'], [
                'form' => $form->createView(),
                'formPaymentMethods' => $formPaymentMethods->createView()
            ])
        );
    }
}