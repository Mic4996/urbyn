<?php

namespace App\Bundles\Core\Form\Traits;

use App\Bundles\Core\Dto\Order\DayOption;
use App\Bundles\Core\Dto\Order\ScheduleOption;
use App\Bundles\Core\Enum\Order\ScheduleType;
use Symfony\Component\Form\CallbackTransformer;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\Validator\Constraints\Regex;

trait ScheduleSectionTrait {

    private function addScheduleSection(FormBuilderInterface $builder, array $scheduleOptions, array $scheduleDays, bool $disableForm = false): void 
    {
        $builder
        ->add('schedule', ChoiceType::class, [
            'label' => 'Quando deseja Receber/Retirar?',
            'expanded' => true,
            'multiple' => false,
            'disabled' => $disableForm,
            'choices' => $scheduleOptions,
            'choice_value' => function ($opt) {
                if ($opt instanceof ScheduleOption) {
                    return $opt->getType()->value;
                }
                return $opt;
            },
            'choice_label' => fn(ScheduleOption $opt) => $opt->getLabel(),
            'choice_attr' => fn(ScheduleOption $opt) => [
                'class' => 'hidden',
                'data-type' => $opt->getType()->value,
                'data-icon' => $opt->getIcon(),
                'data-description' => $opt->getDescription(),
                'data-online-payments' => json_encode($opt->getOnlinePayments()),
                'data-local-payments' => json_encode($opt->getLocalPayments())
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

        $builder->add('scheduledDay', ChoiceType::class, [
            'label' => 'Selecione o dia',
            'required' => false,
            'expanded' => true,
            'multiple' => false,
            'choices' => $scheduleDays,
            'placeholder' => false,
            'disabled' => $disableForm,
            'choice_value' => function ($opt) {
                if ($opt instanceof DayOption) {
                    return $opt->getDate(); // Retorna ex "2026-02-05"
                }
                return $opt; // Se já for string, retorna ela mesma
            },
            'choice_label' => fn(DayOption $opt) => $opt->getDayNumber(),
            'choice_attr' => fn(DayOption $opt) => [
                'class' => 'hidden',
                'data-day-name' => $opt->getDayName(),
                'data-day-number' => $opt->getDayNumber(),
                'data-full-date' => $opt->getFullDate(),
                // Injetamos os dois arrays JSON para o JS decidir qual usar
                'data-delivery-hours' => json_encode($opt->getDeliveryHours()),
                'data-pickup-hours' => json_encode($opt->getPickupHours()),
                'data-online-payments' => json_encode($opt->getOnlinePayments()),
                'data-local-payments' => json_encode($opt->getLocalPayments())
            ],
        ]);

        $builder->get('scheduledDay')->addModelTransformer(new CallbackTransformer(
            fn(?string $dateFromDto) => $dateFromDto, // Do DTO para o Form (valor inicial)
            function ($valueFromForm): ?string {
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
            'disabled' => $disableForm,
            'constraints' => [
                // Esta regex aceita números, dois-pontos, espaços e o traço (ex: "09:00 - 11:00")
                new Regex([
                    'pattern' => '/^[0-9: \-]+$/',
                    'message' => 'O formato do horário é inválido.'
                ]),
            ]
        ]);

        $builder->get('scheduledHour')->addModelTransformer(new CallbackTransformer(
            // Transform: Do DTO/Data para o Form
            fn(?string $hourFromDto) => $hourFromDto, 
            
            // Reverse Transform: Do Form para o DTO (Tratamento da string "HH:mm - HH:mm")
            function (?string $hourFromForm): ?string {
                if (!$hourFromForm) return null;

                // Limpa espaços extras e valida o formato básico "00:00 - 00:00"
                $hourFromForm = trim($hourFromForm);
                if (!str_contains($hourFromForm, '-')) {
                    return $hourFromForm; 
                }

                return $hourFromForm;
            }
        ));
    }
}