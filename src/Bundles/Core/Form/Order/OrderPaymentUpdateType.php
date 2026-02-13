<?php

namespace App\Bundles\Core\Form\Order;

use App\Bundles\Core\Contracts\Order\PaymentConfigurationInterface;
use App\Bundles\Core\Form\Traits\PaymentSectionTrait;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

class OrderPaymentUpdateType extends AbstractType
{
    use PaymentSectionTrait;

    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $this->addPaymentSection($builder, $options['config'], $options['disable_form']);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'disable_form' => false,
            'csrf_protection' => true,
        ]);
        $resolver->setRequired('config');
        $resolver->setAllowedTypes('config', [PaymentConfigurationInterface::class]);
    }
}