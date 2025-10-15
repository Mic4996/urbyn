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
     * 
     * @param WorkspaceProfile $profile O perfil comercial.
     * @param bool $isBlocked Indica se o formulário deve estar desabilitado.
     * @param string|null $urlConfigureGateway URL para configurar o gateway de pagamento (Stripe).
     * @param string|null $urlConfigurePix URL para configurar a conta Pix.
     * 
     * @return array As opções para o formulário.
     */
    public function buildOptions(WorkspaceProfile $profile, bool $isBlocked, ?string $urlConfigureGateway = null, ?string $urlConfigurePix = null): array
    {
        return [
            'disabled_form' => $isBlocked,
            'stripe_gateway_enabled' => $profile->getStripeConnectAccount()?->isFullyEnabled() ?? false,
            'pix_manual_enabled' => $profile->getPixAccount()?->isFullyEnabled() ?? false,
            'url_configure_gateway' => $urlConfigureGateway,
            'url_configure_pix' => $urlConfigurePix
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
