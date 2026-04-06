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
            ->add('description', ChoiceType::class, [
                'label' => 'Justificativa do Ajuste',
                'required' => true,
                'disabled' => $options['disable_form'],
                'choices' => [
                    'Adição de item extra' => 'Adição de item extra solicitado pelo cliente.',
                    'Diferença de peso/quantidade' => 'Ajuste devido à diferença de peso ou quantidade final.',
                    'Taxa de entrega (ajuste)' => 'Reajuste na taxa de entrega conforme combinado.',
                    'Item indisponível (desconto)' => 'Desconto por item em falta no estoque.',
                    'Erro de precificação' => 'Correção de valor por erro no catálogo.',
                    'Desconto de cortesia' => 'Desconto concedido por cortesia do estabelecimento.',
                    'Outro (especificar no chat)' => 'Ajuste manual (detalhes enviados via chat).',
                ],
                'placeholder' => 'Selecione o motivo...',
                'constraints' => [
                    new NotBlank(['message' => 'Selecione uma justificativa para o ajuste.']),
                ],
            ]);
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