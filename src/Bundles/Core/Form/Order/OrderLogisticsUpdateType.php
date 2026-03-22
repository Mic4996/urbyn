<?php

namespace App\Bundles\Core\Form\Order;

use App\Bundles\Core\Form\Traits\LogisticSectionTrait;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

class OrderLogisticsUpdateType extends AbstractType
{
    use LogisticSectionTrait;

    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $this->addLogisticSection($builder, $options['delivery_types'], $options['pickup_addresses'], $options['user_addresses'], $options['disable_form']);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'disable_form' => false,
            'csrf_protection' => true,
        ]);
        $resolver->setRequired(['delivery_types', 'pickup_addresses', 'user_addresses']);
        $resolver->setAllowedTypes('delivery_types', 'array');
        $resolver->setAllowedTypes('pickup_addresses', 'array');
        $resolver->setAllowedTypes('user_addresses', 'array');
    }
}