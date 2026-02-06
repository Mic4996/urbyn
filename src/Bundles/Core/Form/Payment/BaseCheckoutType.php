<?php

namespace App\Bundles\Core\Form\Payment;

use App\Bundles\Core\Dto\Order\DeliveryOption;
use App\Bundles\Core\Dto\Order\OrderCheckoutConfigurationDto;
use App\Bundles\Core\Dto\Order\PaymentMethodDto;
use App\Bundles\Core\Dto\Order\PaymentOption;
use App\Bundles\Core\Enum\Order\DeliveryType;
use App\Bundles\Core\Enum\Payment\PaymentFlow;
use App\Helper\FormIdHelper;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\CallbackTransformer;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\Form\FormView;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints\Length;
use Symfony\Component\Validator\Constraints\Regex;

abstract class BaseCheckoutType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        /** @var OrderCheckoutConfigurationDto $config */
        $config = $options['config'];

        $builder->add('deliveryType', ChoiceType::class, [
            'label' => 'Tipo de Logistica',
            'choices' => $config->enabledDeliveryTypes,
            'choice_value' => fn(?DeliveryOption $opt) => $opt?->getType()->value,
            'choice_label' => fn(DeliveryOption $opt) => $opt->getLabel(),
            'expanded' => true,
            'multiple' => false,
            'choice_attr' => fn(DeliveryOption $opt) => [
                'data-cost' => $opt->getFeeCents(),
                'data-description' => $opt->getDescription(),
                'data-icon' => $opt->getIcon(),
                'class' => 'js-delivery-type-option hidden',
            ],
        ]);

        $builder->get('deliveryType')->addModelTransformer(new CallbackTransformer(
            // Transform: Do DTO para o Form (O DTO tem o Enum, precisamos achar o objeto Option correspondente)
            function (?DeliveryType $enumFromDto) use ($config): ?DeliveryOption {
                if (!$enumFromDto) return null;
                foreach ($config->enabledDeliveryTypes as $option) {
                    if ($option->getType() === $enumFromDto) return $option;
                }
                return null;
            },
            // Reverse Transform: Do Form para o DTO (O Form tem o objeto Option, precisamos extrair o Enum)
            function (?DeliveryOption $optionFromForm): ?DeliveryType {
                return $optionFromForm?->getType();
            }
        ));

        $paymentChoices = array_merge($config->enabledPaymentOnlineMethods, $config->enabledPaymentLocalMethods);

        $builder->add('paymentFlow', ChoiceType::class, [
            'label' => 'Como deseja pagar?',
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
        $builder->add('onlineMethod', ChoiceType::class, [
            'required' => false,
            'expanded' => true,
            'placeholder' => false,
            'choices' => !empty($config->enabledPaymentOnlineMethods) 
                ? $config->enabledPaymentOnlineMethods[0]->getMethods() 
                : [],
            'choice_label' => fn(PaymentMethodDto $m) => $m->label,
            'choice_value' => fn(?PaymentMethodDto $m) => $m?->id,
            'choice_attr' => fn(PaymentMethodDto $m) => [
                'class' => 'js-online-method-option hidden',
                'data-icon' => $m->icon
            ],
        ])
        ->add('localMethod', ChoiceType::class, [
            'required' => false,
            'expanded' => true,
            'placeholder' => false,
            'choices' => !empty($config->enabledPaymentLocalMethods) 
                ? $config->enabledPaymentLocalMethods[0]->getMethods() 
                : [],
            'choice_label' => fn(PaymentMethodDto $m) => $m->label,
            'choice_value' => fn(?PaymentMethodDto $m) => $m?->id,
            'choice_attr' => fn(PaymentMethodDto $m) => [
                'class' => 'js-local-method-option hidden',
                'data-icon' => $m->icon
            ],
        ]);

        // --- Transformer para Online Method ---
        $onlineMethods = !empty($config->enabledPaymentOnlineMethods) 
            ? $config->enabledPaymentOnlineMethods[0]->getMethods() 
            : [];

        $builder->get('onlineMethod')->addModelTransformer(new CallbackTransformer(
            // Do DTO (string) para o Form (Objeto DTO do método)
            function (?string $idFromDto) use ($onlineMethods): ?PaymentMethodDto {
                if (!$idFromDto) return null;
                foreach ($onlineMethods as $method) {
                    if ($method->id === $idFromDto) return $method;
                }
                return null;
            },
            // Do Form (Objeto DTO do método) para o DTO (string ID)
            fn(?PaymentMethodDto $m) => $m?->id
        ));

        // --- Transformer para Local Method ---
        $localMethods = !empty($config->enabledPaymentLocalMethods) 
            ? $config->enabledPaymentLocalMethods[0]->getMethods() 
            : [];

        $builder->get('localMethod')->addModelTransformer(new CallbackTransformer(
            function (?string $idFromDto) use ($localMethods): ?PaymentMethodDto {
                if (!$idFromDto) return null;
                foreach ($localMethods as $method) {
                    if ($method->id === $idFromDto) return $method;
                }
                return null;
            },
            fn(?PaymentMethodDto $m) => $m?->id
        ));

        $builder->add('notes', TextareaType::class, [
            'required' => false,
            'label' => 'Observações (opcional)',
            'attr' => [
                'placeholder' => 'Alguma observação para o pedido?',
                'rows' => 2,
                'maxlength' => 120,
                'class' => 'resize-none'
            ],
            'constraints' => [
                new Length(
                    max: 120, 
                    maxMessage: 'A observação não pode ter mais de {{ limit }} caracteres.'
                ),
                new Regex(
                    pattern: '/^[^<>{};]+$/u', 
                    message: 'A observação contém caracteres inválidos (como < > { } ;).'
                ),
            ],
        ]);
    }

    public function finishView(FormView $view, FormInterface $form, array $options): void
    {
        $view['notes']->vars['attr']['data-pattern'] = json_encode([
            'pattern' => '^[^<>{};]{0,120}$',
            'message' => 'A observação deve ter no máximo 120 caracteres e não pode conter < > { } ;',
            'feedback-id' => FormIdHelper::feedbackId($view['notes']->vars['id'])
        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'config' => null,
        ]);
        $resolver->setRequired('config');
        $resolver->setAllowedTypes('config', [OrderCheckoutConfigurationDto::class]);  
    }
}