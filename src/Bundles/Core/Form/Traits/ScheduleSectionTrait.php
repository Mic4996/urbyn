<?php

namespace App\Bundles\Core\Form\Traits;

use App\Bundles\Core\Contracts\Order\ScheduleConfigurationInterface;
use App\Bundles\Core\Dto\Order\DayOption;
use App\Bundles\Core\Dto\Order\ScheduleOption;
use App\Bundles\Core\Enum\Order\ScheduleType;
use Symfony\Component\Form\CallbackTransformer;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;

trait ScheduleSectionTrait {

    private function addScheduleSection(FormBuilderInterface $builder, ScheduleConfigurationInterface $config, bool $disableForm = false): void {
    
        $dayOptions = $config->getDayOptions();
        $scheduleOptions = $config->getScheduleOptions();
        

        $builder->add('schedule', ChoiceType::class, [
            'label' => 'Quando deseja Receber/Retirar?',
            'expanded' => true,
            'multiple' => false,
            'choices' => $scheduleOptions,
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
                'data-description' => $opt->getDescription(),
                'disabled' => ($opt->getType()->isScheduled() && empty($dayOptions)) || $disableForm,
            ],
        ]);

        $builder->get('schedule')->addModelTransformer(new CallbackTransformer(
            // Transform: Do DTO (Enum) para o Form (Objeto ScheduleOption)
            function (?ScheduleType $enumFromDto) use ($scheduleOptions): ?ScheduleOption {
                if (!$enumFromDto) return null;
                
                foreach ($scheduleOptions as $option) {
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
            function ($valueFromDto) use ($scheduleOptions): ?ScheduleOption {
                if (!$valueFromDto) return null;
                
                // Garante que comparamos strings
                $searchValue = $valueFromDto instanceof \BackedEnum ? $valueFromDto->value : $valueFromDto;

                foreach ($scheduleOptions as $option) {
                    if ($option->getType()->value === $searchValue) {
                        return $option;
                    }
                }
                return null;
            },
            // Reverse Transform: Do Form (Objeto ScheduleOption) para o DTO (string)
            function (?ScheduleOption $optionFromForm): ?string {
                return $optionFromForm?->getType();
            }
        )); */

        $builder->add('scheduled_day', ChoiceType::class, [
            'label' => 'Selecione o dia',
            'required' => false,
            'expanded' => true,
            'multiple' => false,
            'choices' => $dayOptions,
            'disabled' => empty($dayOptions) || $disableForm,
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
            // TRANSFORM: Do DTO (string "2026-02-10") para o Form (Objeto DayOption)
            function (?string $dateFromDto) use ($dayOptions): ?DayOption {
                if (!$dateFromDto) return null;
                
                // Procuramos nas opções configuradas qual objeto DayOption tem essa data
                foreach ($dayOptions as $option) {
                    if ($option->getDate() === $dateFromDto) {
                        return $option;
                    }
                }
                
                return null;
            },
            
            // REVERSE TRANSFORM: Do Form (Objeto DayOption) para o DTO (string)
            function ($valueFromForm): ?string {
                if ($valueFromForm instanceof DayOption) {
                    return $valueFromForm->getDate();
                }
                
                return is_string($valueFromForm) ? $valueFromForm : null;
            }
        ));

   /*      $builder->get('scheduled_day')->addModelTransformer(new CallbackTransformer(
            fn(?string $dateFromDto) => null, // Do DTO para o Form (valor inicial)
            function ($valueFromForm) use ($config): ?string {
                // Se o valor vier do formulário (pode vir como objeto DayOption ou string)
                if ($valueFromForm instanceof DayOption) {
                    return $valueFromForm->getDate();
                }
                
                // Se vier como string (do nosso teste manual ou se o ChoiceType falhar na conversão)
                return is_string($valueFromForm) ? $valueFromForm : null;
            }
        )); */

        $builder
        ->add('scheduled_hour', TextType::class, [
            'required' => false,
            'disabled' => $disableForm,
            'allow_extra_fields' => true,
            'invalid_message' => false, // Evita erro de "This value is not valid"
            'attr' => [
                'class' => 'js-scheduled-hour hidden'
            ]
        ]);
    }
}