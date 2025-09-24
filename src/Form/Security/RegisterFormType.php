<?php

namespace App\Form\Security;

use App\Entity\User;
use App\Security\User\PostAuthenticationRedirectManager;
use App\Support\UI\TailwindForms;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\EmailType;
use Symfony\Component\Form\Extension\Core\Type\PasswordType;
use Symfony\Component\Form\Extension\Core\Type\RepeatedType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints as Assert;

class RegisterFormType extends AbstractType
{

    public function __construct(
        private readonly PostAuthenticationRedirectManager $redirectManager
    ){}

    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        /** @var string|null $urlRedirect */
        $urlRedirect = $options['urlRedirect'] ?? null;
        if($urlRedirect !== null) {
            $this->redirectManager->store($urlRedirect);
        }

        $builder
            ->add('firstName', TextType::class, [
                'label' => 'Nome',
                'label_attr' => ['class' => TailwindForms::LABEL_BASE_CLASSES],
                'required' => true,
                'attr' => [
                    'class' => TailwindForms::INPUT_BASE_CLASSES,
                    'placeholder' => 'Nome',
                    'autocomplete' => 'given-name',
                    'minlength' => 2,
                    'maxlength' => 32,
                    'data-pattern' => json_encode([
                        'pattern' => "^[a-zA-ZÀ-ú\s'-]{2,32}$",
                        'message' => 'O nome deve conter apenas letras e ter entre 2 e 32 caracteres.',
                        'feedback-id' => 'register_form_firstName_feedback'
                    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                ],
                'constraints' => [
                    new Assert\NotBlank(message: 'O nome é obrigatório.'),
                    new Assert\Length(
                        min: 2,
                        max: 32,
                        minMessage: 'O nome deve ter pelo menos {{ limit }} caracteres.',
                        maxMessage: 'O nome não pode ter mais de {{ limit }} caracteres.',
                    ),
                    new Assert\Regex(
                        pattern: "/^[a-zA-ZÀ-ú\s'-]{2,32}$/u",
                        message: 'O nome deve ter entre 2 e 32 caracteres.',
                    )
                ],
            ])
            ->add('lastName', TextType::class, [
                'label' => 'Sobrenome',
                'label_attr' => ['class' => TailwindForms::LABEL_BASE_CLASSES],
                'required' => true,
                'attr' => [
                    'class' => TailwindForms::INPUT_BASE_CLASSES,
                    'placeholder' => 'Sobrenome',
                    'autocomplete' => 'family-name',
                    'minlength' => 2,
                    'maxlength' => 40,
                    'data-pattern' => json_encode([
                        'pattern' => "^[a-zA-ZÀ-ú\s'-]{2,40}$",
                        'message' => 'O sobrenome deve conter apenas letras e ter entre 2 e 40 caracteres.',
                        'feedback-id' => 'register_form_lastName_feedback'
                    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                ],
                'constraints' => [
                    new Assert\NotBlank(message: 'O sobrenome é obrigatório.'),
                    new Assert\Length(
                        min: 2,
                        max: 40,
                        minMessage: 'O sobrenome deve ter pelo menos {{ limit }} caracteres.',
                        maxMessage: 'O sobrenome não pode ter mais de {{ limit }} caracteres.',
                    ),
                    new Assert\Regex(
                        pattern: "/^[a-zA-ZÀ-ú\s'-]{2,40}$/u",
                        message: 'O sobrenome deve ter entre 2 e 32 caracteres.',
                    )
                ],
            ])
            ->add('email', EmailType::class, [
                'label' => 'Email',
                'label_attr' => ['class' => TailwindForms::LABEL_BASE_CLASSES],
                'required' => true,
                'attr' => [
                    'class' => TailwindForms::INPUT_BASE_CLASSES,
                    'placeholder' => 'E-mail',
                    'autocomplete' => 'username',
                ],
                'constraints' => [
                    new Assert\NotBlank(message: 'O e-mail é obrigatório.'),
                    new Assert\Length(
                        min: 5,
                        max: 255,
                        minMessage: 'O e-mail deve ter pelo menos {{ limit }} caracteres.',
                        maxMessage: 'O e-mail não pode ter mais de {{ limit }} caracteres.',
                    ),
                    new Assert\Email(message: 'O endereço de e-mail {{ value }} não é válido.'),
                ],
            ])
            // Usando RepeatedType, o Symfony valida automaticamente se os dois campos são iguais.
            ->add('password', RepeatedType::class, [
                'type' => PasswordType::class,
                'required' => true,
                'invalid_message' => 'Os campos de senha devem corresponder.',
                'first_options'  => [
                    'label' => 'Senha',
                    'label_attr' => ['class' => TailwindForms::LABEL_BASE_CLASSES],
                    'attr' => [
                        'class' => TailwindForms::INPUT_BASE_CLASSES,
                        'placeholder' => 'Senha',
                        'minlength' => 8,
                        'maxlength' => 12,
                        'autocomplete' => 'new-password',
                    ],
                ],
                'second_options' => [
                    'label' => 'Confirmar Senha',
                    'label_attr' => ['class' => TailwindForms::LABEL_BASE_CLASSES],
                    'attr' => [
                        'class' => TailwindForms::INPUT_BASE_CLASSES,
                        'placeholder' => 'Confirmar Senha',
                        'minlength' => 8,
                        'maxlength' => 12,
                        'autocomplete' => 'new-password',
                    ],
                ],
                'constraints' => [
                    new Assert\NotBlank(message: 'Campo obrigatório.'),
                    new Assert\Length(
                        min: 8,
                        max: 12,
                        minMessage: 'A senha deve ter pelo menos {{ limit }} caracteres.',
                        maxMessage: 'A senha não pode ter mais de {{ limit }} caracteres.',
                    ),
                    // Outras constraints de Regex para a senha
                    new Assert\Regex(pattern: '/[A-Z]/', message: 'A senha deve conter uma letra maiúscula.'),
                    new Assert\Regex(pattern: '/[a-z]/', message: 'A senha deve conter uma letra minúscula.'),
                    new Assert\Regex(pattern: '/\d/', message: 'A senha deve conter um número.'),
                    new Assert\Regex(pattern: '/[!@#$%^&*]+/', message: 'Sua senha deve conter pelo menos um caractere especial.'),
                ],
            ])
        ;
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => User::class,
            'urlRedirect' => null
        ]);
    }
}
