<?php

namespace App\Bundles\PaymentBundle\Form;

use App\Bundles\Core\Enum\Payment\PaymentFlow;
use App\Bundles\PaymentBundle\Entity\PaymentMethodSetting;
use App\Bundles\PaymentBundle\Service\PaymentConfigurationGuard;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\CheckboxType;
use Symfony\Component\Form\Extension\Core\Type\SubmitType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

class PaymentMethodSettingType extends AbstractType
{
    public function __construct(
        private readonly PaymentConfigurationGuard $paymentGuard
    ) {}

    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        /** @var PaymentMethodSetting $setting */
        $setting = $options['data'];
        $urlConfigureGateway = $options['url_configure_gateway'];

        $onlineLocked = false;
        $onlineLockedReason = '';

        if (!$this->paymentGuard->isConfiguredCateway($setting->getProfile())) {
            $onlineLocked = true;
            $onlineLockedReason = '<span class="text-red-500 block mt-1">Sua conta no gateway selecionado ainda não está totalmente habilitada para receber pagamentos.</span>';
        }

        // Verifica bloqueios para cada tipo
        if (!$onlineLocked) {
            $onlineLocked = $this->paymentGuard->isMethodTypeLocked($setting->getProfile(), PaymentFlow::ONLINE);
            if ($onlineLocked) {
                $onlineLockedReason = '<span class="text-red-500 block mt-1">Não é possível desativar enquanto houver pedidos pendentes com este método.</span>';
            }
        }
        $deliveryLocked = $this->paymentGuard->isMethodTypeLocked($setting->getProfile(), PaymentFlow::ON_DELIVERY);
        
        $builder
            ->add('enableOnlinePayment', CheckboxType::class, [
                'label' => 'Pagamento Online',
                'required' => false,
                'help' => 'Permite que seus clientes paguem com cartão, pix ou boleto diretamente no checkout. <a href="' . $urlConfigureGateway . '" class="text-indigo-600 dark:text-indigo-400 hover:text-indigo-800">Configurar Gateway</a><br>'
                . $onlineLockedReason,
                'help_html' => true,
                'disabled' => $options['disabled_form'] || $onlineLocked,
                'attr' => ['title' => $onlineLocked ? 'Metodo não disponível' : '']
            ])
            ->add('acceptCash', CheckboxType::class, [
                'label' => 'Dinheiro',
                'required' => false,
            ])
            ->add('acceptCardOnDelivery', CheckboxType::class, [
                'label' => 'Cartão (Maquininha)',
                'required' => false,
            ])
            ->add('acceptPixOnDelivery', CheckboxType::class, [
                'label' => 'Pix Presencial',
                'required' => false,
            ])
            ->add('submit', SubmitType::class, [
                'label' => 'Salvar',
                'disabled' => $options['disabled_form'] || ($onlineLocked && $deliveryLocked),
            ]);

    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => PaymentMethodSetting::class,
            'disabled_form' => false,
            'url_configure_gateway' => null,
        ]);

        $resolver->setAllowedTypes('disabled_form', 'bool');
        $resolver->setAllowedTypes('url_configure_gateway', ['null', 'string']);
    }
}