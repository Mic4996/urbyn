<?php

namespace App\Bundles\Core\Form\Platform;

use App\Bundles\Core\Dto\Platform\Messaging\WhatsAppVerificationDto;
use App\Bundles\Core\Enum\Platform\Messaging\WhatsAppStatus;
use App\Bundles\Core\Form\DataTransformer\PhoneTransformer;
use App\Helper\FormIdHelper;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\Form\Extension\Core\Type\TelType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\Form\FormView;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints\NotBlank;
use Symfony\Component\Validator\Constraints\Regex;

class PhoneFormType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        /** @var WhatsAppStatus $status */
        $status = $options['status'];

        if ($status->isCodeSent()) {
            $builder->add('verificationCode', TextType::class, [
                'label' => 'Código de Verificação',
                'attr' => [
                    'placeholder' => '000000',
                    'maxlength' => 6,
                    'minlength' => 6,
                    'autocomplete' => 'off',
                    'autofocus' => true,
                    'required' => true
                ],
                'constraints' => [
                    new NotBlank(message: 'O código é obrigatório.'),
                    new Regex(pattern: "/^\d{6}$/", message: 'O código deve ter 6 dígitos.')
                ],
            ]);
        } else {
            $builder
                ->add('phone', TelType::class, [
                    'label' => 'Número de telefone',
                    'required' => true,
                    'attr' => [
                        'data-phone-mask' => true,
                        'placeholder' => '(99) 99999-9999',
                        'autocomplete' => 'tel',
                        'minlength' => 15,
                        'maxlength' => 15,
                    ],
                    'constraints' => [
                        new NotBlank(message: 'O telefone é obrigatório.'),
                        new Regex(
                            pattern: "/^\d{11}$/",
                            message: 'O telefone deve ter DDD e 9 dígitos (total de 11 números).',
                        )
                    ],
                ]);
                $builder->get('phone')->addModelTransformer(new PhoneTransformer());
        }
    }

    public function finishView(FormView $view, FormInterface $form, array $options): void
    {
        if (isset($view['phone'])){
            // Centraliza a lógica de feedback
            $view['phone']->vars['attr']['data-pattern'] = json_encode([
                'pattern' => "^\(\d{2}\)\s\d{5}-\d{4}$",
                'message' => 'Por favor, use o formato (99) 99999-9999.',
                'feedback-id' => FormIdHelper::feedbackId($view['phone']->vars['id'])
            ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        }

        if (isset($view['verificationCode'])){
            $view['verificationCode']->vars['attr']['data-pattern'] = json_encode([
                'pattern' => "^\d{6}$",
                'message' => 'O código deve ter 6 dígitos númericos.',
                'feedback-id' => FormIdHelper::feedbackId($view['verificationCode']->vars['id'])
            ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        }
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => WhatsAppVerificationDto::class,
            'status' => WhatsAppStatus::PENDING,
        ]);
        
        $resolver->setAllowedTypes('status', WhatsAppStatus::class);
    }
}