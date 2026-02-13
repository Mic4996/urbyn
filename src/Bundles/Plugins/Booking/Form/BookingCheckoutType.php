<?php

namespace App\Bundles\Plugins\Booking\Form;

use App\Bundles\Core\Dto\Order\DayOption;
use App\Bundles\Core\Dto\Order\ScheduleOption;
use App\Bundles\Core\Entity\Workspace\Address;
use App\Bundles\Core\Enum\Order\ScheduleType;
use App\Bundles\Core\Form\Payment\BaseCheckoutType;
use App\Bundles\Plugins\Booking\Dto\BookingCheckoutConfigurationDto;
use App\Bundles\Plugins\Booking\Dto\BookingOrderCheckoutDto;
use App\Entity\UserAddress;
use Symfony\Component\Form\CallbackTransformer;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\SubmitType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

class BookingCheckoutType extends BaseCheckoutType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        // Renderiza primeiro os campos do CORE (DeliveryType, PaymentFlow, Notes)
        parent::buildForm($builder, $options);

        /** @var BookingCheckoutConfigurationDto $config */
        $config = $options['config'];
        
        // Campo de Retirada
        $builder->add('pickupLocation', ChoiceType::class, [
            'label' => 'Onde você vai retirar?',
            'choices' => $config->enabledPickupAddresses,
            'choice_label' => fn(Address $addr) => sprintf("%s (%s)", $addr->getName(), $addr->getFormattedAddress()),
            'choice_value' => fn(?Address $addr) => $addr ? (string) $addr->getId() : '',
            'placeholder' => 'Selecione um local',
            'required' => false
        ]);

        // Campo de Entrega do Usuário (Opcional: se o DTO tiver esse campo)
        $builder->add('userDeliveryAddress', ChoiceType::class, [
            'label' => 'Entregar em qual endereço?',
            'choices' => $config->enabledUserDeliveryAddresses,
            'choice_label' => fn(UserAddress $addr) => $addr->getFormattedAddress(),
            'choice_value' => fn(?UserAddress $addr) => $addr ? (string) $addr->getId() : '',
            'placeholder' => 'Selecione o endereço',
            'required' => false
        ])
        ->add('schedule', ChoiceType::class, [
            'label' => 'Quando deseja Receber/Retirar?',
            'expanded' => true,
            'multiple' => false,
            'choices' => $config->enabledScheduleOptions,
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
                
                foreach ($config->enabledScheduleOptions as $option) {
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

/*         $builder->get('schedule')->addModelTransformer(new CallbackTransformer(
            // Transform: Do DTO (string/enum) para o Form (Objeto ScheduleOption)
            function ($valueFromDto) use ($config): ?ScheduleOption {
                if (!$valueFromDto) return null;
                
                // Garante que comparamos strings
                $searchValue = $valueFromDto instanceof \BackedEnum ? $valueFromDto->value : $valueFromDto;

                foreach ($config->enabledScheduleOptions as $option) {
                    if ($option->getType()->value === $searchValue) {
                        return $option;
                    }
                }
                return null;
            },
            // Reverse Transform: Do Form (Objeto ScheduleOption) para o DTO (string)
            function (?ScheduleOption $optionFromForm): ?string {
                return $optionFromForm?->getType()->value;
            }
        )); */

        $builder->add('scheduled_day', ChoiceType::class, [
            'label' => 'Selecione o dia',
            'required' => false,
            'expanded' => true,
            'multiple' => false,
            'choices' => $config->dayOptions,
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

        $builder->get('scheduled_day')->addModelTransformer(new CallbackTransformer(
            fn(?string $dateFromDto) => null, // Do DTO para o Form (valor inicial)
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
        ->add('scheduled_hour', TextType::class, [
            'required' => false,
            'allow_extra_fields' => true,
            'invalid_message' => false, // Evita erro de "This value is not valid"
            'attr' => [
                'class' => 'js-scheduled-hour'
            ]
        ])
        ->add('submit', SubmitType::class, [
            'label' => 'Finalizar Pedido',
            'attr' => [
                'data-original-text' => 'Finalizar Pedido'
            ]
        ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        // Garante que as opções da base existam e adiciona as novas
        parent::configureOptions($resolver);
        $resolver->setDefaults([
            'data_class' => BookingOrderCheckoutDto::class,
        ]);
        // Sobrescrevemos o tipo permitido para aceitar o DTO estendido
        $resolver->setAllowedTypes('config', [BookingCheckoutConfigurationDto::class]);
    }
}