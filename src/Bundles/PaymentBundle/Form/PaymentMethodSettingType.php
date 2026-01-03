<?php
// src/Bundles/PaymentBundle/Form/PaymentMethodSettingType.php

namespace App\Bundles\PaymentBundle\Form;

use App\Bundles\PaymentBundle\Entity\PaymentMethodSetting;
use App\Bundles\PaymentBundle\Enum\Gateway;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\CallbackTransformer;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\CheckboxType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

class PaymentMethodSettingType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $disabledForm = $options['disabled_form'];
        $urlConfigureGateway = $options['url_configure_gateway'];
        
        // Buscamos os nomes técnicos e de exibição dos gateways ativos para o radio
        $gatewayChoices = $options['gateway_choices'];

        $builder
            ->add('enableOnlinePayment', CheckboxType::class, [
                'label' => 'Pagamento Online',
                'required' => false,
                'help' => 'Permite que seus clientes paguem com cartão diretamente no checkout. <a href="' . $urlConfigureGateway . '" class="text-indigo-600 dark:text-indigo-400 hover:text-indigo-800">Configurar Gateway</a>',
                'help_html' => true,
                'disabled' => $disabledForm || empty($gatewayChoices),
            ])
            ->add('defaultOnlinePaymentGateway', ChoiceType::class, [
                'label' => 'Gateway Padrão',
                'choices' => $gatewayChoices, 
                'expanded' => true,
                'multiple' => false,
                'choice_value' => fn ($choice) => $choice instanceof \BackedEnum ? $choice->value : $choice,
                'choice_attr' => function($choice, $key, $value) use ($options) {
                    // O $value aqui agora será a string do Enum ou a string do array
                    $disabled = in_array($value, $options['disabled_gateways']);
                    
                    return $disabled ? [
                        'disabled' => 'disabled',
                        'class' => 'opacity-50 cursor-not-allowed',
                        'title' => 'Configure este gateway na seção Recebíveis para ativá-lo.'
                    ] : [
                        'disabled' => false
                    ];
                },
                'required' => false,
                'placeholder' => false,
                'disabled' => $disabledForm || empty($gatewayChoices),
                'label_attr' => ['class' => 'font-semibold'],
            ])
            ->add('enableCashOnDelivery', CheckboxType::class, [
                'label' => 'Pagamento na Entrega ou Retirada',
                'required' => false,
                'help' => 'Permite que o cliente pague somente ao receber ou retirar o pedido.',
                'disabled' => $disabledForm,
            ]);

            $builder->get('defaultOnlinePaymentGateway')->addModelTransformer(new CallbackTransformer(
                // Transform: Enum para String (para exibição no form)
                function ($enumValue): ?string {
                    return $enumValue instanceof Gateway ? $enumValue->value : $enumValue;
                },
                // Reverse Transform: String para Enum (para salvar na entidade)
                function ($stringValue): ?Gateway {
                    if (!$stringValue) return null;
                    return Gateway::tryFrom($stringValue);
                }
            ));
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => PaymentMethodSetting::class,
            'disabled_form' => false,
            'url_configure_gateway' => null,
            'gateway_choices' => [], // Passamos os gateways ativos por aqui
            'disabled_gateways' => [], // Passamos os gateways desabilitados por aqui
        ]);

        $resolver->setAllowedTypes('disabled_form', 'bool');
        $resolver->setAllowedTypes('url_configure_gateway', ['null', 'string']);
        $resolver->setAllowedTypes('gateway_choices', 'array');
        $resolver->setAllowedTypes('disabled_gateways', 'array');
    }
}