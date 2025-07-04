<?php

namespace App\Form\Security;

use Symfony\Component\DependencyInjection\ParameterBag\ParameterBagInterface;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\Form\Extension\Core\Type\EmailType;
use Symfony\Component\Form\Extension\Core\Type\PasswordType;
use Symfony\Component\Validator\Constraints\Length;
use Symfony\Component\Validator\Constraints\NotBlank;
use Symfony\Component\Validator\Constraints\Regex;
use Symfony\Component\Validator\Constraints\Email;
use Symfony\Component\OptionsResolver\OptionsResolver;

class LoginFormType extends AbstractType
{
    public const FORM_NAME = 'login_form';
    public function __construct(
        private readonly ParameterBagInterface $parameterBagInterface
    ){}
    
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $passwordPattern = $this->parameterBagInterface->get('security.password_pattern');
        $passwordPatternInfo = $this->parameterBagInterface->get('security.password_pattern_info');
        
        $builder
            ->add('_username', EmailType::class, [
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
            ->add('_password', PasswordType::class, [
                'label' => 'Senha',
                'required' => true,
                'attr' => [
                    'class' => 'form-control form-control-lg ps-5',
                    'placeholder' => 'Senha',
                    'autocomplete' => 'current-password',

                    /* Validação com js no frontend */
                    'pattern' => $passwordPattern,
                    'minlength' => 8,
                    'maxlength' => 12,
                    'data-pattern' => json_encode([
                        'pattern' => $passwordPattern,
                        'pattern_info' => 'Senha inválida!',
                    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                    
                ],
                'constraints' => [
                    new NotBlank(['message' => 'A senha é obrigatória.']),
                    new Length([
                        'min' => 8,
                        'max' => 12,
                        'minMessage' => 'A senha deve ter pelo menos {{ limit }} caracteres.',
                        'maxMessage' => 'A senha não pode ter mais de {{ limit }} caracteres.',
                    ]),
                    new Regex([
                        'pattern' => "/$passwordPattern/u",
                        'message' => $passwordPatternInfo,
                    ])
                ]
            ]);
    }

    public function getBlockPrefix(): string
    {
        return '';
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => null
        ]);

    }
}
