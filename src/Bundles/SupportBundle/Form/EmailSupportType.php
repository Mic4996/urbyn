<?php

namespace App\Bundles\SupportBundle\Form;

use App\Bundles\SupportBundle\DTO\EmailSupportDTO;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\EmailType;
use Symfony\Component\Form\Extension\Core\Type\SubmitType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

class EmailSupportType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        // A lógica de constraints foi movida para o DTO, deixando o FormType limpo.
        $builder
            ->add('subject', TextType::class, [
                'label' => 'Assunto',
                'attr' => [
                    'class' => 'form-control',
                    'placeholder' => 'Ex: Dúvida sobre a minha fatura',
                    // Atributos para a validação em tempo real no seu frontend
                    'minlength' => 5,
                    'maxlength' => 100,
                    'data-pattern' => json_encode([
                        'pattern' => "^[a-zA-Z0-9áàâãéêíóôõúçÁÀÂÃÉÊÍÓÔÕÚÇ\\s.,?!:'-]{5,100}$",
                        'message' => 'O assunto deve ter entre 5 e 100 caracteres.',
                        'feedback-id' => 'email_support_subject_feedback'
                    ], JSON_UNESCAPED_UNICODE),
                ]
            ])
            ->add('body', TextareaType::class, [
                'label' => 'A sua mensagem',
                'attr' => [
                    'rows' => 5,
                    'class' => 'form-control',
                    'placeholder' => 'Por favor, descreva a sua questão com o máximo de detalhe possível...',
                    'minlength' => 10,
                    'maxlength' => 1000,
                    'data-pattern' => json_encode([
                        'pattern' => "^[a-zA-Z0-9áàâãéêíóôõúçÁÀÂÃÉÊÍÓÔÕÚÇ\\s.,?!:'\"()_*#-]{10,1000}$",
                        'message' => 'A mensagem deve ter entre 10 e 1000 caracteres.',
                        'feedback-id' => 'email_support_body_feedback'
                    ], JSON_UNESCAPED_UNICODE),
                ]
            ])
            ->add('email', EmailType::class, [
                'label' => 'O seu endereço de e-mail',
                'required' => true,
                'attr' => [
                    'class' => 'form-control',
                    'placeholder' => 'exemplo@dominio.com',
                    'autocomplete' => 'username',

                    /* Validação via js no frontend */
                    'minlength' => 5,
                    'maxlength' => 255,
                    'data-pattern' => json_encode([
                        'pattern' => '^[a-zA-Z0-9._%+-]+@[a-zA-Z0-9.-]+\.[a-zA-Z]{2,}$',
                        'message' => 'Por favor, insira um e-mail válido.',
                        'feedback-id' => 'email_support_email_feedback'
                    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                    
                ]
            ])
            // Submit
            ->add('submit', SubmitType::class, [
                'label' => 'Enviar Pedido de Suporte',
            ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => EmailSupportDTO::class,
        ]);
    }
}
