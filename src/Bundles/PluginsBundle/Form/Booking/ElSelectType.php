<?php

namespace App\Bundles\PluginsBundle\Form\Booking;

use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\FormView;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;

class ElSelectType extends AbstractType
{
    public function buildView(FormView $view, FormInterface $form, array $options): void
    {
        $view->vars['attr']['class'] = ($view->vars['attr']['class'] ?? '') . ' js-quantity-select mt-2 block w-1/2';
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'choices' => [],
            //'choice_label' => fn ($choice, $key, $value) => $value,
            //'choice_value' => fn ($choice) => $choice,
            'custom_option' => false,
        ]);
    }

    public function getParent(): string
    {
        return ChoiceType::class;
    }
}