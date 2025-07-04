<?php

namespace App\Form\Security;

use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\Form\Extension\Core\Type\EmailType;
use Symfony\Component\Form\Extension\Core\Type\PasswordType;
use Symfony\Component\Validator\Constraints\Length;
use Symfony\Component\Validator\Constraints\NotBlank;
use Symfony\Component\Validator\Constraints\Regex;
use Symfony\Component\Validator\Constraints\Email;
use Symfony\Component\Form\Extension\Core\Type\HiddenType;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Security\Csrf\CsrfTokenManagerInterface;
use App\Entity\User;
use App\Helper\Security\PasswordRegexHelper;
use Symfony\Component\Form\Extension\Core\Type\TextType;

class RegisterFormType extends AbstractType
{
    public const FORM_NAME = 'register_form';
    public function __construct(
        private readonly CsrfTokenManagerInterface $csrfTokenManager,
        private readonly PasswordRegexHelper $passwordRegexHelper,
    ){}

    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('firstName', TextType::class, [
                'label' => 'Seu nome',
                'required' => true,
                'attr' => [
                    'class' => 'form-control form-control-lg',
                    'placeholder' => 'Nome',
                    'autocomplete' => 'given-name',

                    /* Validação com js no frontend */
                    'minlength' => 2,
                    'maxlength' => 32,
                    'data-pattern' => json_encode([
                        'pattern' => "^[a-zA-ZÀ-ú\s'-]{2,32}$",
                        'pattern_info' => 'O nome deve ter entre 2 e 32 caracteres.'
                    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                ],
                'constraints' => [
                    new NotBlank(['message' => 'O nome é obrigatório.']),
                    new Length([
                        'min' => 2,
                        'max' => 32,
                        'minMessage' => 'O nome deve ter pelo menos {{ limit }} caracteres.',
                        'maxMessage' => 'O nome não pode ter mais de {{ limit }} caracteres.',
                    ]),
                    new Regex([
                        'pattern' => "/^[a-zA-ZÀ-ú\s'-]{2,32}$/u",
                        'message' => 'O nome deve ter entre 2 e 32 caracteres.',
                    ])
                ],
                'mapped' => false
            ])
            
            ->add('lastName', TextType::class, [
                'label' => 'Sobrenome',
                'required' => true,
                'attr' => [
                    'class' => 'form-control form-control-lg',
                    'placeholder' => 'Sobrenome',
                    'autocomplete' => 'family-name',

                    /* Validação com js no frontend */
                    'minlength' => 2,
                    'maxlength' => 32,
                    'data-pattern' => json_encode([
                        'pattern' => "^[a-zA-ZÀ-ú\s'-]{2,32}$",
                        'pattern_info' => 'O sobrenome deve ter entre 2 e 32 caracteres.'
                    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                ],
                'constraints' => [
                    new NotBlank(['message' => 'O sobrenome é obrigatório.']),
                    new Length([
                        'min' => 2,
                        'max' => 32,
                        'minMessage' => 'O sobrenome deve ter pelo menos {{ limit }} caracteres.',
                        'maxMessage' => 'O sobrenome não pode ter mais de {{ limit }} caracteres.',
                    ]),
                    new Regex([
                        'pattern' => "/^[a-zA-ZÀ-ú\s'-]{2,32}$/u",
                        'message' => 'O sobrenome deve ter entre 2 e 32 caracteres.',
                    ])
                ],
                'mapped' => false
            ])
            ->add('email', EmailType::class, [
                'label' => 'Endereço de E-mail',
                'required' => true,
                'attr' => [
                    'class' => 'form-control form-control-lg ps-5',
                    'placeholder' => 'Digite seu e-mail',
                    'autocomplete' => 'username',

                    /* Validação via js no frontend */
                    'minlength' => 5,
                    'maxlength' => 255,
                    'data-pattern' => json_encode([
                        'pattern' => '^[a-zA-Z0-9._%+-]+@[a-zA-Z0-9.-]+\.[a-zA-Z]{2,255}$',
                        'pattern_info' => 'Por favor, insira um e-mail válido.'
                    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                    
                ],
                'constraints' => [
                    new NotBlank(['message' => 'O e-mail é obrigatório.']),
                    new Length([
                        'min' => 5,
                        'max' => 255,
                        'minMessage' => 'O e-mail deve ter pelo menos {{ limit }} caracteres.',
                        'maxMessage' => 'O e-mail não pode ter mais de {{ limit }} caracteres.',
                    ]),
                    new Email(['message' => 'O endereço de e-mail {{ value }} não é válido.']),
                ],
            ])
            ->add('password', PasswordType::class, [
                'label' => 'Nova senha',
                'required' => true,
                'attr' => [
                    'class' => 'form-control form-control-lg ps-5',
                    'placeholder' => 'Nova senha',
                    'autocomplete' => 'new-password',

                    /* Validação com js no frontend */
                    'data-password-requirements' => json_encode(
                        $this->passwordRegexHelper->getRequirementList(), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
                    ),
                    'pattern' => $this->passwordRegexHelper->getPatternForHtml(),
                    'title' => $this->passwordRegexHelper->getMessage(),
                    'minlength' => 8,
                    'maxlength' => 12,
                ],
                'constraints' => [
                    new NotBlank(['message' => 'A nova senha é obrigatória.']),
                    new Length([
                        'min' => 8,
                        'max' => 12,
                        'minMessage' => 'A senha deve ter pelo menos {{ limit }} caracteres.',
                        'maxMessage' => 'A senha não pode ter mais de {{ limit }} caracteres.',
                    ]),
                    $this->passwordRegexHelper->getRegexConstraint()
                ],
                'mapped' => false
            ])
            ->add('confirmPassword', PasswordType::class, [
                'label' => 'Confirme a senha',
                'required' => true,
                'attr' => [
                    'class' => 'form-control form-control-lg ps-5',
                    'placeholder' => 'Confirme a nova senha',
                    'autocomplete' => 'new-password',

                    /* Validação com js no frontend */
                    'pattern' => $this->passwordRegexHelper->getPatternForHtml(),
                    'title' => $this->passwordRegexHelper->getMessage(),
                    'minlength' => 8,
                    'maxlength' => 12,
                ],
                'constraints' => [
                    new NotBlank(['message' => 'A comfirmação da senha é obrigatória.']),
                    new Length([
                        'min' => 8,
                        'max' => 12,
                        'minMessage' => 'A senha deve ter pelo menos {{ limit }} caracteres.',
                        'maxMessage' => 'A senha não pode ter mais de {{ limit }} caracteres.',
                    ]),
                    $this->passwordRegexHelper->getRegexConstraint(),
                ],
                'mapped' => false
            ])
            ->add('csrf_token', HiddenType::class, [
                'data' => $this->csrfTokenManager->getToken(self::FORM_NAME)->getValue(),
                'mapped' => false
            ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => User::class,
            'csrf_protection' => false,
        ]);
    }
}
