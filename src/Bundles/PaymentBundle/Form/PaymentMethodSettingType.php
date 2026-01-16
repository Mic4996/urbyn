<?php

namespace App\Bundles\PaymentBundle\Form;

use App\Bundles\Core\Enum\Payment\PaymentFlow;
use App\Bundles\PaymentBundle\Entity\PaymentMethodSetting;
use App\Bundles\PaymentBundle\Service\PaymentConfigurationGuard;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\CheckboxType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

class PaymentMethodSettingType extends AbstractType
{
    public function __construct(
        private readonly PaymentConfigurationGuard $paymentGuard
    ) {}

    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $setting = $options['data'];
        $urlConfigureGateway = $options['url_configure_gateway'];

        // Verifica bloqueios para cada tipo
        $onlineLocked = $this->paymentGuard->isMethodTypeLocked($setting->getProfile(), PaymentFlow::ONLINE);
        $deliveryLocked = $this->paymentGuard->isMethodTypeLocked($setting->getProfile(), PaymentFlow::ON_DELIVERY);
        
        $builder
            ->add('enableOnlinePayment', CheckboxType::class, [
                'label' => 'Pagamento Online',
                'required' => false,
                'help' => 'Permite que seus clientes paguem com cartão, pix ou boleto diretamente no checkout. <a href="' . $urlConfigureGateway . '" class="text-indigo-600 dark:text-indigo-400 hover:text-indigo-800">Configurar Gateway</a>',
                'help_html' => true,
                'disabled' => $options['disabled_form'] || $onlineLocked,
                'attr' => ['title' => $onlineLocked ? 'Bloqueado por pedidos pendentes' : '']
            ])
            ->add('enableCashOnDelivery', CheckboxType::class, [
                'label' => 'Pagamento na Entrega ou Retirada',
                'required' => false,
                'help' => 'Permite que o cliente pague somente ao receber ou retirar o pedido.',
                'disabled' => $options['disabled_form'] || $deliveryLocked,
                'attr' => ['title' => $deliveryLocked ? 'Bloqueado por pedidos pendentes' : '']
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