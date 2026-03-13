<?php

declare(strict_types=1);

namespace App\Bundles\PaymentBundle\Form;

use App\Bundles\PaymentBundle\DTO\StripeConnectManualDTO;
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

class StripeConnectManualType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        // Campo Account ID (Opcional, usado apenas para reconexão manual)
        if ($options['require_account_id']) {
            $builder->add('accountId', TextType::class, [
                'label' => 'ID da Conta Stripe',
                'required' => true,
                'constraints' => [
                    new NotBlank(['message' => 'O ID da conta Stripe é obrigatório.']),
                    // O Stripe Account ID é geralmente um prefixo seguido por 16-24 caracteres (ex: acct_xxxxxxxx)
                    new Regex([
                        'pattern' => '/^acct_[a-zA-Z0-9]{16,24}$/',
                        'message' => 'O formato do ID da conta Stripe é inválido.'
                    ]),
                ],
            ]);
        }

        // Campo PIN de 4 dígitos (Sempre necessário)
        $builder->add('securityPin', TextType::class, [
            'label' => 'Senha PIN de 4 dígitos para Reconexão',
            'required' => true,
            'attr' => [
                'maxlength' => 4,
                'minlength' => 4,
            ],
            'constraints' => [
                new NotBlank(['message' => 'O PIN de segurança é obrigatório.']),
                new Length([
                    'min' => 4, 
                    'max' => 4, 
                    'exactMessage' => 'O PIN deve conter exatamente {{ limit }} dígitos.'
                ]),
                new Regex([
                    'pattern' => '/^\d{4}$/', 
                    'message' => 'O PIN deve conter apenas 4 dígitos numéricos (0-9).'
                ]),
            ],
        ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            // Define se o campo accountId é necessário.
            'require_account_id' => true,
            'csrf_protection' => true,
            'data_class' => StripeConnectManualDTO::class
        ]);
    }
    
    // --- LÓGICA DE VALIDAÇÃO FRONTEND ---
    
    public function finishView(FormView $view, FormInterface $form, array $options): void
    {
        // Aplicar validação no campo securityPin
        if (isset($view['securityPin'])) {
            // Regex compatível com JS moderno: Exatamente 4 dígitos numéricos
            $jsPattern = '^\d{4}$'; 
            $message = 'O PIN deve conter exatamente 4 dígitos numéricos (0-9).';

            $view['securityPin']->vars['attr']['data-pattern'] = json_encode([
                'pattern' => $jsPattern,
                'message' => $message,
                'feedback-id' => FormIdHelper::feedbackId($view['securityPin']->vars['id'])
            ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        }
        
        // Aplicar validação no campo accountId (se estiver presente)
        if (isset($view['accountId'])) {
             // Regex compatível com JS moderno: acct_ seguido por 16 a 24 alfanuméricos
            $jsPattern = '^acct_[A-Za-z0-9]{16,24}$'; 
            $message = 'O formato do ID da conta Stripe é inválido. Ex: acct_xxxxxxxxxxxxxxxxxx';

            $view['accountId']->vars['attr']['data-pattern'] = json_encode([
                'pattern' => $jsPattern,
                'message' => $message,
                'feedback-id' => FormIdHelper::feedbackId($view['accountId']->vars['id'])
            ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        }
    }
}