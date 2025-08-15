<?php

namespace App\Form\User;

use App\Entity\UserPreference;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\CheckboxType;
use Symfony\Component\Form\Extension\Core\Type\SubmitType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

class UserPreferenceType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('themeDark', CheckboxType::class, [
                'label' => 'Tema Escuro',
                'required' => false,
            ])
            ->add('cookieConsent', CheckboxType::class, [
                'label' => 'Aceitar cookies do site',
                'attr' => [
                    'description' => 'Permite o uso de cookies para melhorar sua experiência de navegação e personalizar o conteúdo do site.'
                ],
                'required' => false,
            ])
            ->add('submit', SubmitType::class, [
                'label' => 'Salvar Alterações',
            ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => UserPreference::class
        ]);
    }
}
