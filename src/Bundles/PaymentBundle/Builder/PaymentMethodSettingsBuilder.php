<?php

namespace App\Bundles\PaymentBundle\Builder;

use App\Bundles\PaymentBundle\Entity\PaymentMethodSetting;
use App\Bundles\PaymentBundle\Form\PaymentMethodSettingType;
use App\Bundles\PaymentBundle\Service\PaymentMethodService;
use App\Bundles\Workspace\Entity\WorkspaceProfile;
use Symfony\Component\Form\FormFactoryInterface;
use Symfony\Component\Form\FormInterface;

class PaymentMethodSettingsBuilder
{
    public function __construct(
        private readonly FormFactoryInterface $formFactory,
        private readonly PaymentMethodService $paymentMethodService
    ) {}

    /**
     * Cria o form de configurações de pagamento já preenchido com os dados atuais do perfil.
     */
    public function buildForm(WorkspaceProfile $profile, array $options = []): FormInterface
    {
        $settings = $profile->getPaymentMethodSetting() ?? new PaymentMethodSetting();
        $settings->setProfile($profile);

        return $this->formFactory->create(PaymentMethodSettingType::class, $settings, $options);
    }

    /** 
     * Monta as opções para o form de configurações de pagamento.
     */
    public function buildOptions(bool $isBlocked, array $gatewayChoices, array $disabledChoices, ?string $urlConfigureGateway = null): array
    {
        return [
            'disabled_form' => $isBlocked,
            'url_configure_gateway' => $urlConfigureGateway,
            'gateway_choices' => $gatewayChoices,
            'disabled_gateways' => $disabledChoices
        ];
    }

    /**
     * Processa o submit do form, atualizando as configurações de pagamento.
     * Retorna `true` se foi salvo com sucesso, `false` caso contrário.
     */
    public function handleFormSubmit(FormInterface $form, WorkspaceProfile $profile): bool
    {
        if (!$form->isValid()) {
            return false;
        }

        /** @var PaymentMethodSetting $data */
        $data = $form->getData();
        $this->paymentMethodService->configurePaymentMethods(
            $data, $profile
        );

        return true;
    }

    /**
     * Retorna os dados de view (por exemplo, para Twig).
     */
    public function buildViewData(WorkspaceProfile $profile): array
    {
        return [
            'form' => $this->buildForm($profile)->createView(),
            'profile' => $profile,
            'settings' => $profile->getPaymentMethodSetting(),
        ];
    }
}
