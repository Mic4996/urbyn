<?php

namespace App\Bundles\Core\Form\Order;

use App\Bundles\Core\Dto\Order\DayOption;
use App\Bundles\Core\Dto\Order\DeliveryOption;
use App\Bundles\Core\Dto\Order\OrderCheckoutDataConfigDto;
use App\Bundles\Core\Dto\Order\PaymentOption;
use App\Bundles\Core\Dto\Order\ScheduleOption;
use App\Bundles\Core\Entity\Workspace\Address;
use App\Bundles\Core\Enum\Order\DeliveryType;
use App\Bundles\Core\Enum\Order\ScheduleType;
use App\Entity\UserAddress;
use App\Helper\FormIdHelper;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\CallbackTransformer;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\SubmitType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\Form\FormView;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints\Length;
use Symfony\Component\Validator\Constraints\Regex;

class CheckoutType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        /** @var OrderCheckoutDataConfigDto $config */
        $config = $options['config'];

        $builder->add('deliveryType', ChoiceType::class, [
            'label' => 'Tipo de Logistica',
            'choices' => $config->deliveryTypes,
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
                foreach ($config->deliveryTypes as $option) {
                    if ($option->getType() === $enumFromDto) return $option;
                }
                return null;
            },
            // Reverse Transform: Do Form para o DTO (O Form tem o objeto Option, precisamos extrair o Enum)
            function (?DeliveryOption $optionFromForm): ?DeliveryType {
                return $optionFromForm?->getType();
            }
        ));

        $builder->add('paymentMethod', ChoiceType::class, [
            'label' => 'Forma de Pagamento',
            'expanded' => true,
            'multiple' => false,
            'choices' => $config->paymentOptions,
            'choice_value' => fn(?PaymentOption $opt) => $opt?->getMethod()->value,
            'choice_label' => fn(PaymentOption $opt) => $opt->getLabel(),
            'choice_attr' => fn(PaymentOption $opt) => [
                'data-icon' => $opt->getIcon(),
                'data-description' => $opt->getDescription(),
                'data-flow' => $opt->getFlow()->isOnline() ? 'online' : 'local',
                'class' => 'js-payment-method-option hidden',
            ],
        ]);
        $builder->get('paymentMethod')->addModelTransformer(new CallbackTransformer(
            // Transform: Do DTO para o Form
            function ($methodFromDto) use ($config): ?PaymentOption {
                if (!$methodFromDto) return null;
                foreach ($config->paymentOptions as $option) {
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

        $builder->add('pickupLocation', ChoiceType::class, [
            'label' => 'Onde você vai retirar?',
            'choices' => $config->pickupAddresses,
            'choice_label' => fn(Address $addr) => sprintf("%s (%s)", $addr->getName(), $addr->getFormattedAddress()),
            'choice_value' => fn(?Address $addr) => $addr ? (string) $addr->getId() : '',
            'expanded' => true,  // Renderiza como radios/checkboxes
            'multiple' => false, // Garante que seja apenas uma escolha (Radio)
            'required' => false,
            'placeholder' => false, // Removido placeholder pois radios não usam
        ])
        ->add('userDeliveryAddress', ChoiceType::class, [
            'label' => 'Entregar em qual endereço?',
            'choices' => $config->userAddresses,
            'choice_label' => fn(UserAddress $addr) => $addr->getFormattedAddress(),
            'choice_value' => fn(?UserAddress $addr) => $addr ? (string) $addr->getId() : '',
            'expanded' => true,
            'multiple' => false,
            'required' => false,
            'placeholder' => false,
        ])
        ->add('schedule', ChoiceType::class, [
            'label' => 'Quando deseja Receber/Retirar?',
            'expanded' => true,
            'multiple' => false,
            'choices' => $config->scheduleOptions,
            'choice_value' => function ($opt) {
                if ($opt instanceof ScheduleOption) {
                    return $opt->getType()->value;
                }
                return $opt;
            },
            'choice_label' => fn(ScheduleOption $opt) => $opt->getLabel(),
            'choice_attr' => fn(ScheduleOption $opt) => [
                'class' => 'js-schedule-type-option hidden',
                'data-type' => $opt->getType()->value,
                'data-icon' => $opt->getIcon(),
                'data-description' => $opt->getDescription()
            ],
        ]);

        $builder->get('schedule')->addModelTransformer(new CallbackTransformer(
            // Transform: Do DTO (Enum) para o Form (Objeto ScheduleOption)
            function (?ScheduleType $enumFromDto) use ($config): ?ScheduleOption {
                if (!$enumFromDto) return null;
                
                foreach ($config->scheduleOptions as $option) {
                    if ($option->getType() === $enumFromDto) {
                        return $option;
                    }
                }
                return null;
            },
            // Reverse Transform: Do Form (Objeto ScheduleOption) para o DTO (Enum)
            function (?ScheduleOption $optionFromForm): ?ScheduleType {
                return $optionFromForm?->getType(); // Retorna o Enum diretamente!
            }
        ));

        $builder->add('scheduledDay', ChoiceType::class, [
            'label' => 'Selecione o dia',
            'required' => false,
            'expanded' => true,
            'multiple' => false,
            'choices' => $config->scheduleDays,
            'placeholder' => false,
            'choice_value' => function ($opt) {
                if ($opt instanceof DayOption) {
                    return $opt->getDate(); // Retorna ex "2026-02-05"
                }
                return $opt; // Se já for string, retorna ela mesma
            },
            'choice_label' => fn(DayOption $opt) => $opt->getDayNumber(),
            'choice_attr' => fn(DayOption $opt) => [
                'class' => 'js-schedule-day hidden',
                'data-day-name' => $opt->getDayName(),
                'data-day-number' => $opt->getDayNumber(),
                'data-full-date' => $opt->getFullDate(),
                // Injetamos os dois arrays JSON para o JS decidir qual usar
                'data-delivery-hours' => json_encode($opt->getDeliveryHours()),
                'data-pickup-hours' => json_encode($opt->getPickupHours()),
            ],
        ]);

        $builder->get('scheduledDay')->addModelTransformer(new CallbackTransformer(
            fn(?string $dateFromDto) => $dateFromDto, // Do DTO para o Form (valor inicial)
            function ($valueFromForm) use ($config): ?string {
                // Se o valor vier do formulário (pode vir como objeto DayOption ou string)
                if ($valueFromForm instanceof DayOption) {
                    return $valueFromForm->getDate();
                }
                
                // Se vier como string (do nosso teste manual ou se o ChoiceType falhar na conversão)
                return is_string($valueFromForm) ? $valueFromForm : null;
            }
        ));

        $builder
        ->add('scheduledHour', TextType::class, [
            'required' => false,
            'allow_extra_fields' => true,
            'attr' => [
                'class' => 'js-scheduled-hour'
            ],
            'constraints' => [
                // Regex básica para garantir formato HH:MM caso o JS envie algo
                new Regex('/^([01]?[0-9]|2[0-3]):[0-5][0-9]$/'), 
            ]
        ])
        ->add('notes', TextareaType::class, [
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
        ])
        ->add('submit', SubmitType::class, [
            'label' => 'Finalizar Pedido',
            'attr' => [
                'data-original-text' => 'Finalizar Pedido'
            ]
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
        $resolver->setAllowedTypes('config', [OrderCheckoutDataConfigDto::class]);  
    }
}