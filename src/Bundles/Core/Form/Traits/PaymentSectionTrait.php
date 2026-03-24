<?php

namespace App\Bundles\Core\Form\Traits;

use App\Bundles\Core\Dto\Order\PaymentOption;
use Symfony\Component\Form\CallbackTransformer;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\FormBuilderInterface;

trait PaymentSectionTrait {

    private function addPaymentSection(
        FormBuilderInterface $builder, 
        array $paymentOptions, 
        bool $disableForm = false,
        bool $canTransactOnline = true 
    ): void {

        $builder->add('paymentMethod', ChoiceType::class, [
            'label' => 'Forma de Pagamento',
            'expanded' => true,
            'multiple' => false,
            'disabled' => $disableForm,
            'choices' => $paymentOptions,
            'choice_value' => fn(?PaymentOption $opt) => $opt?->getMethod()->value,
            'choice_label' => fn(PaymentOption $opt) => $opt->getLabel(),
            'choice_attr' => fn(PaymentOption $opt) => [
                'data-icon' => $opt->getIcon(),
                'data-description' => $opt->getDescription(),
                'data-flow' => $opt->getFlow()->isOnline() ? 'online' : 'local',
                'class' => 'hidden',
            ],
            'choice_attr' => function(PaymentOption $opt) use ($canTransactOnline) {
                $isOnline = $opt->getMethod()->isOnline();
                
                // Se for online e o usuário não puder transacionar, desabilitamos a opção
                $disabled = $isOnline && !$canTransactOnline;

                return array_filter([
                    'data-icon' => $opt->getIcon(),
                    'data-description' => $opt->getDescription(),
                    'data-flow' => $isOnline ? 'online' : 'local',
                    'class' => 'hidden',
                    'disabled' => $disabled ? 'disabled' : null,
                ]);
            },
        ]);
        $builder->get('paymentMethod')->addModelTransformer(new CallbackTransformer(
            // Transform: Do DTO para o Form
            function ($methodFromDto) use ($paymentOptions): ?PaymentOption {
                if (!$methodFromDto) return null;
                foreach ($paymentOptions as $option) {
                    // Se o DTO tem o Enum, achamos o objeto Option
                    if ($option->getMethod() === $methodFromDto) return $option;
                }
                return null;
            },
            // Reverse Transform: Do Form para o DTO (Aqui está o truque!)
            function (?PaymentOption $optionFromForm) use ($builder) {
                if (!$optionFromForm) return null;

                // IMPORTANTE: Como o Form está mapeado para o DTO, o Symfony 
                // espera retornar apenas o valor de 'paymentMethod'.
                // Mas precisamos setar o 'paymentFlow' manualmente no objeto pai.
                
                // A melhor forma de lidar com isso no CheckoutDto é:
                return $optionFromForm?->getMethod();
            }
        ));
    }
}