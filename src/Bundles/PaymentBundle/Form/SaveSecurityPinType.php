<?php

declare(strict_types=1);

namespace App\Bundles\PaymentBundle\Form;

use App\Helper\FormIdHelper;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\Form\FormView;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints\Length;
use Symfony\Component\Validator\Constraints\NotBlank;
use Symfony\Component\Validator\Constraints\Regex;

class SaveSecurityPinType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('securityPin', TextType::class, [
                'label' => 'PIN de Segurança',
                'attr' => [
                    'placeholder' => '0000',
                    'minlength' => 4,
                    'maxlength' => 4,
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
    
    public function finishView(FormView $view, FormInterface $form, array $options): void
    {
        // Regex compatível com JS moderno: Exatamente 4 dígitos numéricos
        $jsPattern = '^\d{4}$'; 
        $message = 'O PIN deve conter exatamente 4 dígitos numéricos (0-9).';

        $view['securityPin']->vars['attr']['data-pattern'] = json_encode([
            'pattern' => $jsPattern,
            'message' => $message,
            'feedback-id' => FormIdHelper::feedbackId($view['securityPin']->vars['id'])
        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'csrf_protection' => true,
            'method' => 'POST',
        ]);
    }
}