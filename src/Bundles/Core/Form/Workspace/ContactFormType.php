<?php

namespace App\Bundles\Core\Form\Workspace;

use App\Bundles\Core\Entity\Workspace\Contact;
use App\Bundles\Core\Form\DataTransformer\PhoneTransformer;
use App\Helper\FormIdHelper;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\CheckboxType;
use Symfony\Component\Form\Extension\Core\Type\EmailType;
use Symfony\Component\Form\Extension\Core\Type\TelType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\Form\FormView;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints\Email;
use Symfony\Component\Validator\Constraints\NotBlank;
use Symfony\Component\Validator\Constraints\Regex;

class ContactFormType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
           ->add('email', EmailType::class, [
                'label' => 'E-mail de contato (público)',
                'required' => false,
                'attr' => [
                    'placeholder' => 'contato@empresa.com',
                    'minlength' => 5,
                    'maxlength' => 80
                ],
                'constraints' => [
                    new Email(message: 'E-mail inválido.'),
                ],
            ])
            ->add('phone', TelType::class, [
                'label' => 'Número de telefone',
                'required' => true,
                'attr' => [
                    'data-phone-mask' => 'true',
                    'placeholder' => '(99) 9999-9999', // Placeholder neutro
                    'autocomplete' => 'tel',
                    'minlength' => 14, // Mínimo para fixo: (41) 3012-4589
                    'maxlength' => 15, // Máximo para celular: (41) 99999-9999
                ],
                'constraints' => [
                    new NotBlank(message: 'O telefone é obrigatório.'),
                    new Regex(
                        pattern: "/^\d{10,11}$/", // Aceita 10 ou 11 dígitos
                        message: 'O telefone deve ter DDD e 8 ou 9 dígitos.',
                    )
                ],
            ]);
            $builder->get('phone')->addModelTransformer(new PhoneTransformer());
            $builder->add('phoneIsWhatsapp', CheckboxType::class, [
                'label' => 'Este número é WhatsApp?',
                'required' => false,
            ])
            ->add('billingEmail', EmailType::class, [
                'label' => 'E-mail de faturamento (privado)',
                'required' => false,
                'help' => 'Usado para conexões de gatways e notas fiscais. Não será exibido no perfil.',
                'attr' => [
                    'placeholder' => 'financeiro@empresa.com',
                    'maxlength' => 80
                ],
                'constraints' => [
                    new Email(message: 'E-mail de faturamento inválido.'),
                ],
            ]);
    }

    public function finishView(FormView $view, FormInterface $form, array $options): void
    {
        $view['phone']->vars['attr']['data-pattern'] = json_encode([
            'pattern' => '^\(\d{2}\)\s\d{4,5}-\d{4}$',
            'message' => 'Por favor, use o formato (99) 99999-9999 ou (99) 9999-9999.',
            'feedback-id' => FormIdHelper::feedbackId($view['phone']->vars['id'])
        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

        $view['email']->vars['attr']['data-pattern'] = json_encode([
            'pattern' => "^[a-zA-ZÀ-ú0-9._%+-]+@[a-zA-ZÀ-ú0-9.-]+\.[a-zA-Z]{2,}$",
            'message' => 'E-mail inválido.',
            'feedback-id' => FormIdHelper::feedbackId($view['email']->vars['id'])
        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

        $view['billingEmail']->vars['attr']['data-pattern'] = json_encode([
            'pattern' => "^[a-zA-ZÀ-ú0-9._%+-]+@[a-zA-ZÀ-ú0-9.-]+\.[a-zA-Z]{2,}$",
            'message' => 'E-mail inválido.',
            'feedback-id' => FormIdHelper::feedbackId($view['billingEmail']->vars['id'])
        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => Contact::class,
        ]);
    }
}
