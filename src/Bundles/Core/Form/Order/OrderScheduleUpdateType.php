<?php

namespace App\Bundles\Core\Form\Order;

use App\Bundles\Core\Contracts\Order\ScheduleConfigurationInterface;
use App\Bundles\Core\Form\Traits\ScheduleSectionTrait;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

class OrderScheduleUpdateType extends AbstractType
{
    use ScheduleSectionTrait;

    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $this->addScheduleSection($builder, $options['config'], $options['disable_form']);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'disable_form' => false,
            'csrf_protection' => true,
        ]);
        $resolver->setRequired('config');
        $resolver->setAllowedTypes('config', [ScheduleConfigurationInterface::class]);
    }
}