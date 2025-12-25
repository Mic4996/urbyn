<?php

declare(strict_types=1);

namespace App\Bundles\PaymentBundle\Form;

use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\NumberType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints\Length;
use Symfony\Component\Validator\Constraints\NotBlank;
use Symfony\Component\Validator\Constraints\Regex;

class SaveSecurityPinType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            // O nome do campo deve ser 'securityPin' para coincidir com o campo do DTO
            ->add('securityPin', NumberType::class, [
                'label' => 'PIN de Segurança',
                'html5' => true,
                'attr' => [
                    'placeholder' => '____',
                    'min' => 0,
                    'max' => 9999,
                    'inputmode' => 'numeric',
                ],
                // Validações
                'constraints' => [
                    new NotBlank(['message' => 'O PIN de segurança é obrigatório.']),
                    new Length([
                        'min' => 4,
                        'max' => 4,
                        'exactMessage' => 'O PIN deve ter exatamente {{ limit }} dígitos.',
                    ]),
                    // Garante que é numérico (embora NumberType já ajude, Regex reforça o formato)
                    new Regex([
                        'pattern' => '/^\d{4}$/',
                        'message' => 'O PIN deve ser composto apenas por 4 dígitos numéricos.',
                    ]),
                ],
            ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'csrf_protection' => true,
            'method' => 'POST',
        ]);
    }
}