<?php

namespace App\Bundles\Core\Form\Order;

use App\Bundles\Core\Form\Traits\ScheduleSectionTrait;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

class OrderScheduleUpdateType extends AbstractType
{
    use ScheduleSectionTrait;

    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $this->addScheduleSection($builder, $options['schedule_options'], $options['schedule_day_options'], $options['disable_form']);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'disable_form' => false,
            'csrf_protection' => true,
        ]);
        $resolver->setRequired(['schedule_options', 'schedule_day_options']);
        $resolver->setAllowedTypes('schedule_options', 'array');
        $resolver->setAllowedTypes('schedule_day_options', 'array');
    }
}