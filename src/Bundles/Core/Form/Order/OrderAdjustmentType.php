<?php

namespace App\Bundles\Core\Form\Order;

use App\Bundles\Core\Entity\Order\OrderAdjustment;
use App\Bundles\Core\Enum\Order\AdjustmentType;
use App\Helper\FormIdHelper;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\MoneyType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\Form\FormView;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints\NotBlank;
use Symfony\Component\Validator\Constraints\Length;
use Symfony\Component\Validator\Constraints\Regex;
use Symfony\Component\Validator\Constraints\Positive;

class OrderAdjustmentType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('type', ChoiceType::class, [
                'label' => 'Tipo de Ajuste',
                'choices' => AdjustmentType::cases(),
                'choice_value' => fn(?AdjustmentType $type) => $type?->value,
                'choice_label' => fn(AdjustmentType $type) => $type->getLabel(),
                'expanded' => true,
                'multiple' => false,
                'required' => true,
                // Injetamos metadados para renderizar como cartões coloridos no Twig
                'choice_attr' => fn(AdjustmentType $type) => array_filter([
                    'data-icon' => $type->getIcon(),
                    'data-color' => $type->getColorClass(),
                    'class' => 'js-adjustment-type hidden',
                    'disabled' => $options['disable_form'] ? 'disabled' : null
                ]),
                'constraints' => [new NotBlank(['message' => 'Selecione o tipo de ajuste.'])],
            ])
            ->add('amount', MoneyType::class, [
                'currency' => false,
                'required' => true,
                'divisor' => 100,
                'label' => 'Valor do Ajuste',
                'attr' => ['placeholder' => '0,00'],
                'disabled' => $options['disable_form'],
                'constraints' => [
                    new NotBlank(['message' => 'Informe o valor.']),
                    new Positive(['message' => 'O valor deve ser maior que zero.']), // O sinal vem do AdjustmentType
                ],
            ])
            ->add('description', TextareaType::class, [
                'label' => 'Justificativa',
                'required' => true,
                'disabled' => $options['disable_form'],
                'attr' => [
                    'placeholder' => 'Descreva o motivo para o ajuste.',
                    'rows' => 2,
                    'maxlength' => 180,
                    'class' => 'resize-none'
                ],
                'constraints' => [
                    new NotBlank(['message' => 'A justificativa não pode estar vazia.']),
                    new Length(
                        max: 180, 
                        maxMessage: 'A justificativa deve ter no máximo {{ limit }} caracteres.'
                    ),
                    new Regex(
                        pattern: '/^[^<>{};]+$/u', 
                        message: 'A justificativa contém caracteres inválidos (como < > { } ;).'
                    ),
                ],
            ]);
    }

    public function finishView(FormView $view, FormInterface $form, array $options): void
    {
        // Sincronizando o data-pattern com o maxlength definido no buildForm
        $view['description']->vars['attr']['data-pattern'] = json_encode([
            'pattern' => '^[^<>{};]{0,180}$',
            'message' => 'A justificativa deve ter no máximo 180 caracteres e não pode conter < > { } ;',
            'feedback-id' => FormIdHelper::feedbackId($view['description']->vars['id'])
        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => OrderAdjustment::class, 
            'csrf_protection' => true,
            'disable_form' => false,
        ]);
    }
}