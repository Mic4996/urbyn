<?php
// src/Form/Security/CreateNewPasswordFormType.php
namespace App\Form\Security;

use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\PasswordType;
use Symfony\Component\Form\Extension\Core\Type\RepeatedType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints as Assert;

class CreateNewPasswordFormType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            // Usando RepeatedType para validar a senha e a confirmação
            ->add('password', RepeatedType::class, [
                'type' => PasswordType::class,
                'invalid_message' => 'Os campos de senha devem corresponder.',
                'required' => true,
                'first_options'  => ['label' => 'Nova Senha'],
                'second_options' => ['label' => 'Confirmar Nova Senha'],
                'constraints' => [
                    new Assert\NotBlank(),
                    new Assert\Length(min: 8, minMessage: 'Sua senha deve ter pelo menos {{ limit }} caracteres'),
                    new Assert\Regex(pattern: '/[A-Z]/',  message: 'Sua senha deve conter pelo menos uma letra maiúscula.'),
                    new Assert\Regex(pattern: '/[a-z]/', message: 'Sua senha deve conter pelo menos uma letra minúscula.'),
                    new Assert\Regex(pattern: '/\d/', message: 'Sua senha deve conter pelo menos um número.'),
                    new Assert\Regex(pattern: '/[!@#$%^&*]+/', message: 'Sua senha deve conter pelo menos um caractere especial.'),
                ],
            ])
        ;
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => null,
            // habilitar CSRF protection para segurança adicional
            'csrf_protection' => true,
        ]);
    }
}