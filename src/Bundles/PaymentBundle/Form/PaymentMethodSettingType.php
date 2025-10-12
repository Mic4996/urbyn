<?php

namespace App\Bundles\PaymentBundle\Form;

use App\Bundles\PaymentBundle\Entity\PaymentMethodSetting;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\CheckboxType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

class PaymentMethodSettingType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $disabledForm = $options['disabled_form'];
        $stripeEnabled = $options['stripe_gateway_enabled'];
        $pixManualEnabled = $options['pix_manual_enabled'];
        $urlConfigureGateway = $options['url_configure_gateway'];
        $urlConfigurePix = $options['url_configure_pix'];

        $builder
            ->add('enableOnlinePayment', CheckboxType::class, [
                'label' => 'Pagamento Online',
                'required' => false,
                'help' => 'Permite que seus clientes paguem com cartão de crédito ou débito diretamente no checkout. <a href="' . $urlConfigureGateway . '" class="text-indigo-600 dark:text-indigo-400 hover:text-indigo-800 dark:hover:text-indigo-200">Configurar Gateway</a>',
                // desabilita se o form estiver globalmente desabilitado ou se o gateway não estiver ativo
                'disabled' => $disabledForm || !$stripeEnabled,
            ])
            ->add('enableManualPix', CheckboxType::class, [
                'label' => 'Pix Manual',
                'required' => false,
                'help' => 'O cliente verá a chave Pix e precisará confirmar o pagamento manualmente. <a href="' . $urlConfigurePix . '" class="text-indigo-600 dark:text-indigo-400 hover:text-indigo-800 dark:hover:text-indigo-200">Configurar Pix</a>',
                'disabled' => $disabledForm || !$pixManualEnabled,
            ])
            ->add('enableCashOnDelivery', CheckboxType::class, [
                'label' => 'Pagamento na Entrega ou Retirada',
                'required' => false,
                'help' => 'Permite que o cliente pague somente ao receber ou retirar o pedido.',
                'disabled' => $disabledForm,
            ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => PaymentMethodSetting::class,
            // opções custom que você pode usar ao criar o form
            'disabled_form' => false,
            'stripe_gateway_enabled' => false,
            'url_configure_gateway' => null,
            'pix_manual_enabled' => false,
            'url_configure_pix' => null,
        ]);

        $resolver->setAllowedTypes('disabled_form', 'bool');
        $resolver->setAllowedTypes('stripe_gateway_enabled', 'bool');
        $resolver->setAllowedTypes('url_configure_gateway', ['null', 'string']);
        $resolver->setAllowedTypes('url_configure_pix', ['null', 'string']);
        $resolver->setAllowedTypes('pix_manual_enabled', 'bool');
    }
}
