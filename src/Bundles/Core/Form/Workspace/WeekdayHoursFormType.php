<?php

namespace App\Bundles\Core\Form\Workspace;

use App\Bundles\Core\Entity\Workspace\WeekdayHour;
use App\Bundles\Core\Enum\Workspace\HourType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\CollectionType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\SubmitType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

class WeekdayHoursFormType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $hours = $options['data'] ?? null;
        $builder
            ->add('hourType', ChoiceType::class, [
                'choices' => HourType::toChoice(),
                'label' => 'Tipo de Horário',
                'required' => true,
            ])
            ->add('dailyHours', CollectionType::class, [
                'entry_type' => DailyHourFormType::class,
                'entry_options' => [
                    'hours' => is_null($hours) ? [] : $hours->getDailyHours(),
                ], 
                'allow_add' => false,
                'allow_delete' => false,
                'by_reference' => false,
            ])
            ->add('submit', SubmitType::class, [
                'label' => 'Salvar',
            ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => WeekdayHour::class,
        ]);
    }
}
