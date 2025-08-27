<?php

namespace App\Bundles\SupportBundle\Form;

use App\Bundles\SupportBundle\Entity\SupportTicket;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\SubmitType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints\NotBlank;
use Symfony\Component\Validator\Constraints\Regex;

class SupportTicketType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('subject', TextareaType::class, [
                'label' => 'Assunto',
                'attr' => [
                    'placeholder' => 'Ex: Problema com o pedido 12345',
                    // Validação frontend (minlength/maxlength são boas para feedback imediato do navegador)
                    'minlength' => 5,
                    'maxlength' => 30,
                    'data-pattern' => json_encode([
                        'pattern' => "^[a-zA-Z0-9áàâãéêíóôõúçÁÀÂÃÉÊÍÓÔÕÚÇ\\s.,?!:'-]{5,30}$",
                        'message' => 'O assunto deve conter entre 5 e 30 caracteres. Apenas letras, números e pontuação básica (.,?!:\'-) são permitidos.',
                        'feedback-id' => 'support_ticket_subject_feedback'
                    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                ],
                'constraints' => [
                    new NotBlank(
                         message: 'Por favor, preencha o campo de assunto.',
                    ),
                    new Regex(
                        pattern: "/^[a-zA-Z0-9áàâãéêíóôõúçÁÀÂÃÉÊÍÓÔÕÚÇ\\s.,?!:'-]{5,30}$/u",
                        message: 'O assunto contém caracteres inválidos. Utilize apenas letras, números e pontuação comum (.,?!:\'-). O tamanho deve ser entre 5 e 30 caracteres.',
                    )
                ],
            ])
            ->add('submit', SubmitType::class, [
                'label' => 'Abrir Ticket'
            ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => SupportTicket::class
        ]);
    }
}