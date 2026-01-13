<?php

namespace App\Bundles\Core\Form\Workspace;

use App\Bundles\Core\Entity\Workspace\DailyHour;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\CheckboxType;
use Symfony\Component\Form\Extension\Core\Type\TimeType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

class DailyHourFormType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('isBusinessOpen', CheckboxType::class, [
                'label' => 'Aberto',
                'required' => false,
            ])
            ->add('openingTime', TimeType::class, [
                'label' => 'Abre',
                'required' => true,
                'widget' => 'single_text',
                'input' => 'datetime',
                'empty_data' => '00:00',
                'attr' => [
                    'placeholder' => 'hh:mm',
                ]
            ])
            ->add('closingTime', TimeType::class, [
                'label' => 'Fecha',
                'required' => true,
                'widget' => 'single_text',
                'input' => 'datetime',
                'empty_data' => '00:00',
                'attr' => [
                    'placeholder' => 'hh:mm'
                ]
            ])
            ->add('additionalOpeningTime', TimeType::class, [
                'label' => 'Abre',
                'required' => true,
                'widget' => 'single_text',
                'input' => 'datetime',
                'empty_data' => '00:00',
                'attr' => [
                    'placeholder' => 'hh:mm'
                ]
            ])
            ->add('additionalClosingTime', TimeType::class, [
                'label' => 'Fecha',
                'required' => true,
                'widget' => 'single_text',
                'input' => 'datetime',
                'empty_data' => '00:00',
                'attr' => [
                    'placeholder' => 'hh:mm'
                ]
            ])
            ->add('isAdditionalTimeSaved', CheckboxType::class, [
                'label' => 'x',
                'required' => false,
                'attr' => [
                    'hidden' => true,
                ],
            ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => DailyHour::class,
        ]);

        // Define a opção 'hours' como opcional
        $resolver->setDefined(['hours']);
    }
}
