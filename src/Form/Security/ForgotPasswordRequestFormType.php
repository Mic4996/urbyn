<?php
// src/Form/Security/ForgotPasswordRequestFormType.php

namespace App\Form\Security;

use App\DTO\Security\RequestPasswordResetDTO;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\EmailType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

class ForgotPasswordRequestFormType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('email', EmailType::class, [
                'label' => 'Endereço de e-mail',
                'attr' => [
                    'placeholder' => 'seu@email.com',
                    'class' => 'block w-full rounded-md border-gray-300 pl-10 focus:border-blue-500 focus:ring-blue-500 sm:text-sm',
                ],
            ])
        ;
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            // Conecta este formulário ao nosso DTO
            'data_class' => RequestPasswordResetDTO::class,
        ]);
    }
}