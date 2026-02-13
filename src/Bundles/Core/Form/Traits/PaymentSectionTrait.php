<?php

namespace App\Bundles\Core\Form\Traits;

use App\Bundles\Core\Contracts\Order\PaymentConfigurationInterface;
use App\Bundles\Core\Dto\Order\PaymentOption;
use App\Bundles\Core\Enum\Payment\PaymentFlow;
use App\Bundles\Core\Enum\Payment\PaymentMethod;
use Symfony\Component\Form\CallbackTransformer;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\EnumType;
use Symfony\Component\Form\FormBuilderInterface;

trait PaymentSectionTrait {

    private function addPaymentSection(FormBuilderInterface $builder, PaymentConfigurationInterface $config, bool $disableForm = false): void {
        $paymentChoices = array_merge(
            $config->getEnabledPaymentOnlineMethods(), 
            $config->getEnabledPaymentLocalMethods()
        );

        $builder->add('paymentFlow', ChoiceType::class, [
            'label' => 'Como deseja pagar?',
            'disabled' => $disableForm,
            'expanded' => true,
            'multiple' => false,
            'choices' => $paymentChoices,
            'choice_value' => fn(?PaymentOption $opt) => $opt?->getFlow()->value,
            'choice_label' => fn(PaymentOption $opt) => $opt->getLabel(),
            'choice_attr' => fn(PaymentOption $opt) => [
                'class' => 'js-payment-flow-option hidden',
                'data-flow' => $opt->getFlow()->value,
                'data-icon' => $opt->getIcon(),
                'data-description' => $opt->getDescription()
            ],
        ]);

        // Aplicando o Transformer para converter PaymentOption <-> PaymentFlow (Enum)
        $builder->get('paymentFlow')->addModelTransformer(new CallbackTransformer(
            // Transform: Do DTO para o Form (Busca a Option correspondente ao Enum)
            function (?PaymentFlow $flowFromDto) use ($paymentChoices): ?PaymentOption {
                if (!$flowFromDto) return null;
                foreach ($paymentChoices as $option) {
                    if ($option->getFlow() === $flowFromDto) return $option;
                }
                return null;
            },
            // Reverse Transform: Do Form para o DTO (Extrai o Enum da Option selecionada)
            function (?PaymentOption $optionFromForm): ?PaymentFlow {
                return $optionFromForm?->getFlow();
            }
        ));

        $builder->add('onlineMethod', EnumType::class, [
            'required' => false,
            'disabled' => $disableForm,
            'expanded' => true,
            'placeholder' => false,
            'class' => PaymentMethod::class,
            'choices' => !empty($config->getEnabledPaymentOnlineMethods()) 
                ? $config->getEnabledPaymentOnlineMethods()[0]->getMethods()
                : [],
            'choice_label' => fn(PaymentMethod $m) => $m->getLabel(),
            'choice_value' => fn(?PaymentMethod $m) => $m?->value,
            'choice_attr' => fn(PaymentMethod $m) => [
                'class' => 'js-online-method-option hidden',
                'data-icon' => $m->getIcon(),
                'data-color' => $m->getColorClass()
            ],
        ])
        ->add('localMethod', EnumType::class, [
            'required' => false,
            'disabled' => $disableForm,
            'expanded' => true,
            'placeholder' => false,
            'class' => PaymentMethod::class,
            'choices' => !empty($config->getEnabledPaymentLocalMethods()) 
                ? $config->getEnabledPaymentLocalMethods()[0]->getMethods() 
                : [],
            'choice_label' => fn(PaymentMethod $m) => $m->getLabel(),
            'choice_value' => fn(?PaymentMethod $m) => $m?->value,
            'choice_attr' => fn(PaymentMethod $m) => [
                'class' => 'js-local-method-option hidden',
                'data-icon' => $m->getIcon(),
                'data-color' => $m->getColorClass(),
            ],
        ]);
    }
}