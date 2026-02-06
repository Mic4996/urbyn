<?php

namespace App\Form\Type;

use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\FormView;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;

class SizeSelectType extends AbstractType
{
    public function buildView(FormView $view, FormInterface $form, array $options): void
    {
        $view->vars['attr'] = $view->vars['attr'] ?? [];
        $view->vars['attr']['class'] = ($view->vars['attr']['class'] ?? '') . ' mt-4';
        $view->vars['attr']['data-options-display-name'] = 'Tamanho';
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'expanded' => true,
            'multiple' => false,
            'choice_attr' => function($choice, $key, $value) {
                return [
                    'data-option-value' => $value, 
                    'data-option-name' => $choice->getAbbreviation(),
                    'data-option-description' => (!empty($choice->getName()) ? '(' . $choice->getName() . ')' : ''),
                ];
            },
            'choice_value' => fn ($choice) => $choice?->getId(),
            'choice_label' => fn ($choice) => $choice?->getAbbreviation(),
        ]);
    }

    public function getParent(): string
    {
        return ChoiceType::class;
    }
}