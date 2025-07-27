<?php

namespace App\Form\Type;

use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;

class KeyValueType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options)
    {
        $builder
            ->add('key', TextType::class, [
                'label' => 'Chave',
                'required' => false,
                'attr' => [
                    'placeholder' => 'Chave',
                    'class' => 'form-control',
                ],
            ])
            ->add('value', TextType::class, [
                'label' => 'Valor',
                'required' => false,
                'attr' => [
                    'placeholder' => 'Valor',
                    'class' => 'form-control',
                ],
            ]);
    }
}
