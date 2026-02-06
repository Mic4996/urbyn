<?php

namespace App\Bundles\Core\Form\Workspace;

use App\Bundles\Core\Entity\Workspace\WorkspaceProfile;
use App\Helper\FormIdHelper;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\CheckboxType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\Form\Extension\Core\Type\SubmitType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\Form\FormView;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints\Length;
use Symfony\Component\Validator\Constraints\Regex;

class WorkspaceProfileSettingsFormType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
        ->add('isActive', CheckboxType::class, [
            'label' => 'Exibir perfil publicamente',
            /* 'disabled' => $options['disabled_form'], */
            'required' => false,
            'help' => 'Se desativado, os plugins, informações de contato, endereço e horários não serão exibidos publicamente. Você poderá configurar uma mensagem personalizada para os visitantes logo abaixo.',
        ])
        ->add('absenceMessage', TextareaType::class, [
            'label' => false,
            'required' => false,
            /* 'disabled' => $options['disabled_form'], */
            'attr' => [
                'placeholder' => 'Digite uma mensagem de ausência',
                'rows' => 4,
                'minlength' => 10,
                'maxlength' => 255
            ],
            'constraints' => [
                new Length(
                    min: 10,
                    minMessage: 'A mensagem de ausência deve ter pelo menos {{ limit }} caracteres.',
                    max: 255,
                    maxMessage: 'A mensagem de ausência não pode ter mais de {{ limit }} caracteres.',
                ),
                new Regex(
                    pattern: '/^[a-zA-ZÀ-ÿ0-9\s.,!?&"()\-\+]{10,255}$/u',
                    message: 'A mensagem de ausência pode conter apenas letras, números, espaços e os seguintes símbolos: . , ! ? & \' " ( ) - +',
                ),
            ],
        ])
        ->add('submit', SubmitType::class, [
            'label' => 'Salvar',
            /* 'disabled' => $options['disabled_form'] */
        ]);
    }
   
    public function finishView(FormView $view, FormInterface $form, array $options): void
    {
        $view['absenceMessage']->vars['attr']['data-pattern'] = json_encode([
            'pattern' => '^[a-zA-ZÀ-ÿ0-9\s.,!?&"()\-\+]{10,255}$',
            'message' => 'A mensagem de ausência pode conter apenas letras, números, espaços e os seguintes símbolos: . , ! ? & " ( ) - +',
            'feedback-id' => FormIdHelper::feedbackId($view['absenceMessage']->vars['id'])
        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => WorkspaceProfile::class,
            'disabled_form' => false,
        ]);
        $resolver->setAllowedTypes('disabled_form', ['bool']);
    }
}
