<?php

namespace App\Form\User;

use App\DTO\User\UserProfileDTO;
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

        $builder
            ->add('firstName', TextType::class, [
                'label' => 'Nome',
                'required' => true,
                'disabled' => $isDisabled,
                'attr' => [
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
                    new NotBlank(message: 'O nome é obrigatório.'),
                    new Length(min: 2, max: 32),
                    new Regex(pattern: "/^[a-zA-ZÀ-ú\s'-]{2,32}$/u", message: 'O nome contém caracteres inválidos.'),
                ],
            ])
            ->add('lastName', TextType::class, [
                'label' => 'Sobrenome',
                'required' => true,
                'disabled' => $isDisabled,
                'attr' => [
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
                    new NotBlank(message: 'O sobrenome é obrigatório.'),
                    new Length(min: 2, max: 40),
                    new Regex(pattern: "/^[a-zA-ZÀ-ú\s'-]{2,40}$/u", message: 'O sobrenome contém caracteres inválidos.'),
                ],
            ])
            ->add('email', EmailType::class, [
                'label' => 'Endereço de E-mail',
                'required' => true,
                'disabled' => $isDisabled,
                'attr' => [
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
                    new NotBlank(message: 'O e-mail é obrigatório.'),
                    new Email(message: 'O endereço de e-mail não é válido.'),
                    new Length(min: 5, max: 255),
                ],
            ])

            ->add('phone', TelType::class, [
                'label' => 'Número de telefone',
                'required' => true,
                'disabled' => $isDisabled,
                'attr' => [
                    'placeholder' => '55 11 91234-5678',
                    'minlength' => 17,
                    'maxlength' => 17,
                    'data-pattern' => json_encode([
                        'pattern' => "^\d{2} \d{2} \d{4,5}-\d{4}$",
                        'message' => 'Formato esperado para o telefone: 55 11 91234-5678',
                        'feedback-id' => 'user_data_form_phone_feedback'
                    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)
                ],
                'constraints' => [
                    new NotBlank(message: 'O telefone é obrigatório.'),
                    new Regex(
                        pattern: "/^\d{2} \d{2} \d{4,5}-\d{4}$/",
                        message: 'Formato esperado para o telefone: 55 11 91234-5678',
                    ),
                ],
            ])
            ->add('submit', SubmitType::class, [
                'label' => 'Salvar Alterações',
                'disabled' => $isDisabled
            ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => UserProfileDTO::class
        ]);
    }
}