<?php

namespace App\Bundles\SupportBundle\Form;

use App\Bundles\SupportBundle\Entity\SupportMessage;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints\NotBlank;
use Symfony\Component\Validator\Constraints\Regex;

class SupportMessageType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        // Mais permissiva para um chat, mas ainda segura. Permite letras, números, acentos,
        // quebras de linha (\s), e a pontuação mais comum.
        // Não permite '<' ou '>' para prevenir injeção de HTML/JS.
        //$messagePattern = "/^[a-zA-Z0-9áàâãéêíóôõúçÁÀÂÃÉÊÍÓÔÕÚÇ\\s.,?!:'\"()_*#-]{2,300}$/u";
        $messagePattern = "/^[^<>]{2,300}$/u";
        
        // Mensagem de ajuda para o utilizador no frontend
        $patternInfo = 'A sua mensagem deve conter entre 2 e 300 caracteres. Apenas letras, números e pontuação comum são permitidos.';

        $builder
            ->add('content', TextareaType::class, [
                'label' => 'Sua mensagem',
                'attr' => [
                    'rows' => 4, // 4 linhas é geralmente suficiente para a UI
                    'placeholder' => 'Descreva a sua questão em detalhe...',
                    // Atributos para a validação em tempo real do seu JavaScript
                    'minlength' => 2,
                    'maxlength' => 300,
                    'data-pattern' => json_encode([
                        // A regex para o HTML não precisa dos delimitadores / nem do modificador u
                        'pattern' => trim($messagePattern, '/u'), 
                        'message' => $patternInfo,
                        'feedback-id' => 'support_message_content_feedback',
                    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                ],
                'constraints' => [
                    new NotBlank(
                        message: 'Por favor, escreva uma mensagem antes de enviar.',
                    ),
                    new Regex(
                        pattern: $messagePattern,
                        message: 'A sua mensagem contém caracteres inválidos ou o tamanho não é permitido (mínimo 2, máximo 2000 caracteres).',
                    ),
                ],
            ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => SupportMessage::class,
        ]);
    }
}
