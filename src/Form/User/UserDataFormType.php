<?php

namespace App\Form\User;

use App\DTO\User\UserProfileDTO;
use App\Entity\User;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\Form\Extension\Core\Type\TelType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\Extension\Core\Type\EmailType;
use Symfony\Component\Form\Extension\Core\Type\SubmitType;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints\Length;
use Symfony\Component\Validator\Constraints\NotBlank;
use Symfony\Component\Validator\Constraints\Regex;
use Symfony\Component\Validator\Constraints\Email;

class UserDataFormType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        /** @var UserProfileDTO|null $user */
        $user = $options['data'];

        // Lógica para desabilitar campos, mantida como no seu original
        $isDisabled = !$user || !$user->isEmailConfirmed || $user->isPendingEmailChange;

        // Estilos padrão para os campos do formulário
        $defaultInputClass = 'relative block w-full appearance-none rounded-md border border-gray-300 px-3 py-2 text-gray-900 disabled:opacity-50 placeholder-gray-500 focus:z-10 focus:border-indigo-500 focus:outline-none focus:ring-indigo-500 sm:text-sm';
        $defaultLabelClass = 'block text-sm font-medium leading-6 text-gray-900 dark:text-white';

        $builder
            ->add('firstName', TextType::class, [
                'label' => 'Nome',
                'required' => true,
                'disabled' => $isDisabled,
                'label_attr' => ['class' => $defaultLabelClass],
                'attr' => [
                    'class' => $defaultInputClass,
                    'placeholder' => 'Seu primeiro nome',
                    'autocomplete' => 'given-name',
                    'minlength' => 2,
                    'maxlength' => 32,
                    'data-pattern' => json_encode([
                        'pattern' => "^[a-zA-ZÀ-ú\s'-]{2,32}$",
                        'message' => 'O nome deve conter apenas letras e ter entre 2 e 32 caracteres.',
                        'feedback-id' => 'user_data_form_firstName_feedback'
                    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                ],
                'constraints' => [
                    new NotBlank(['message' => 'O nome é obrigatório.']),
                    new Length(['min' => 2, 'max' => 32]),
                    new Regex(['pattern' => "/^[a-zA-ZÀ-ú\s'-]{2,32}$/u", 'message' => 'O nome contém caracteres inválidos.']),
                ],
            ])
            ->add('lastName', TextType::class, [
                'label' => 'Sobrenome',
                'required' => true,
                'disabled' => $isDisabled,
                'label_attr' => ['class' => $defaultLabelClass],
                'attr' => [
                    'class' => $defaultInputClass,
                    'placeholder' => 'Seu sobrenome',
                    'autocomplete' => 'family-name',
                    'minlength' => 2,
                    'maxlength' => 40,
                    'data-pattern' => json_encode([
                        'pattern' => "^[a-zA-ZÀ-ú\s'-]{2,40}$",
                        'message' => 'O sobrenome deve conter apenas letras e ter entre 2 e 40 caracteres.',
                        'feedback-id' => 'user_data_form_lastName_feedback'
                    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                ],
                'constraints' => [
                    new NotBlank(['message' => 'O sobrenome é obrigatório.']),
                    new Length(['min' => 2, 'max' => 40]),
                    new Regex(['pattern' => "/^[a-zA-ZÀ-ú\s'-]{2,40}$/u", 'message' => 'O sobrenome contém caracteres inválidos.']),
                ],
            ])
            ->add('email', EmailType::class, [
                'label' => 'Endereço de E-mail',
                'required' => true,
                'disabled' => $isDisabled,
                'label_attr' => ['class' => $defaultLabelClass],
                'attr' => [
                    'class' => $defaultInputClass . ' pl-10',
                    'placeholder' => 'seu@email.com',
                    'autocomplete' => 'email',
                    'minlength' => 5,
                    'maxlength' => 255,
                    'data-pattern' => json_encode([
                        'pattern' => "^[a-zA-Z0-9._%+-]+@[a-zA-Z0-9.-]+\.[a-zA-Z]{2,}$",
                        'message' => 'O e-mail deve ser um endereço válido.',
                        'feedback-id' => 'user_data_form_email_feedback'
                    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                ],
                'constraints' => [
                    new NotBlank(['message' => 'O e-mail é obrigatório.']),
                    new Email(['message' => 'O endereço de e-mail não é válido.']),
                    new Length(['min' => 5, 'max' => 255]),
                ],
            ])

            ->add('phone', TelType::class, [
                'label' => 'Número de telefone',
                'required' => true,
                'disabled' => $isDisabled,
                'label_attr' => ['class' => $defaultLabelClass],
                'attr' => [
                    'class' => $defaultInputClass,
                    'placeholder' => '(XX) 9XXXX-XXXX',
                    'autocomplete' => 'tel',
                    ':class' => "{ 'border-red-500': error }",
                    'x-model' => "phone",
                    '@blur' => "validatePhone",
                    '@input' => "formatPhone",
                ],
                'constraints' => [
                    new NotBlank(['message' => 'O número de telefone é obrigatório.']),
                ]
            ])
            ->add('submit', SubmitType::class, [
                'label' => 'Salvar Alterações',
                'disabled' => $isDisabled,
                'attr' => [
                    'class' => 'rounded-md bg-indigo-600 px-3 py-2 text-sm font-semibold disabled:opacity-50 text-white shadow-sm hover:bg-indigo-500 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-indigo-600 cursor-pointer'
                ]
            ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => UserProfileDTO::class
        ]);
    }
}