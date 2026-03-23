<?php

namespace App\Bundles\AppPanelBundle\Form;

use App\Helper\FormIdHelper;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\Form\FormView;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints\Length;
use Symfony\Component\Validator\Constraints\NotBlank;
use Symfony\Component\Validator\Constraints\Regex;

class VerificationRejectionType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('rejectionNote', TextareaType::class, [
                'required' => true,
                'label' => 'Motivo da Rejeição',
                'attr' => [
                    'placeholder' => 'Explique detalhadamente o motivo da divergência...',
                    'rows' => 4,
                    'maxlength' => 120,
                    'class' => 'resize-none'
                ],
                'constraints' => [
                    new NotBlank(
                        message: 'O motivo da rejeição é obrigatório.'
                    ),
                    new Length(
                        max: 120,
                        maxMessage: 'O motivo não pode ter mais de {{ limit }} caracteres.'
                    ),
                    new Regex(
                        pattern: '/^[^<>{};]+$/u',
                        message: 'O texto contém caracteres inválidos (como < > { } ;).'
                    ),
                ],
            ]);
    }

    public function finishView(FormView $view, FormInterface $form, array $options): void
    {
        // Adiciona a validação client-side via data-attribute para o seu JS de formulários
        $view['rejectionNote']->vars['attr']['data-pattern'] = json_encode([
            'pattern' => '^[^<>{};]{1,120}$',
            'message' => 'O motivo deve ter no máximo 120 caracteres e não pode conter < > { } ;',
            'feedback-id' => FormIdHelper::feedbackId($view['rejectionNote']->vars['id'])
        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([]);
    }
}