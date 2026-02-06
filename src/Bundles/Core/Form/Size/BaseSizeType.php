<?php

namespace App\Bundles\Core\Form\Size;

use App\Bundles\Core\Entity\Contract\SizeableInterface;
use App\Helper\FormIdHelper;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\MoneyType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\Form\FormEvent;
use Symfony\Component\Form\FormEvents;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\Form\FormView;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints\GreaterThanOrEqual;
use Symfony\Component\Validator\Constraints\Length;
use Symfony\Component\Validator\Constraints\NotBlank;
use Symfony\Component\Validator\Constraints\Regex;

class BaseSizeType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('name', TextType::class, [
                'label' => 'Nome do tamanho',
                'required' => false,
                'attr' => [
                    'data-size-name' => '',
                    'placeholder' => 'Nome do tamanho',
                    'minlength' => 1,
                    'maxlength' => 25
                ],
                'constraints' => [
                    //new NotBlank(message: 'Por favor, informe um nome para o tamanho.'),
                    new Length(
                        min: 1,
                        minMessage: 'O nome do tamanho deve ter no mínimo {{ limit }} caracteres.',
                        max: 25,
                        maxMessage: 'O nome do tamanho deve ter no máximo {{ limit }} caracteres.'
                    ),
                    new Regex(
                        pattern: "/^$|^[A-Za-zÀ-ÿ0-9][A-Za-zÀ-ÿ0-9 .,'\-()]{1,25}[A-Za-zÀ-ÿ0-9)]$/u",
                        message: 'Use apenas letras, números e os caracteres . , \' - ( ).'
                    ),
                ],
            ])
            ->add('abbreviation', TextType::class, [
                'label' => 'Abreviação',
                'required' => true,
                'attr' => [
                    'data-size-abbreviation' => '',
                    'placeholder' => 'Ex.: P, M, G',
                    'maxlength' => 5,
                    'minlength' => 1
                ],
                'constraints' => [
                    new NotBlank(message: 'Por favor, informe a abreviação do tamanho.'),
                    new Length(
                        min: 1,
                        minMessage: 'A abreviação deve ter no mínimo {{ limit }} caracteres.',
                        max: 5,
                        maxMessage: 'A abreviação deve ter no máximo {{ limit }} caracteres.'
                    ),
                    new Regex(
                        pattern: "/^[A-Za-z0-9 ,.-]{1,5}$/",
                        message: 'Use apenas letras, números e os caracteres . , -'
                    ),
                ],
            ])
            ->add('priceModifierCents', MoneyType::class, [
                'currency' => false,
                'divisor' => 100, // Divide por 100 ao exibir e multiplica ao salvar
                'label' => 'Variação de preço por unidade (R$)',
                'required' => false,
                'empty_data' => '0',
                'attr' => [
                    'data-amount' => true
                ],
                'constraints' => [
                    new GreaterThanOrEqual(
                        value: 0,
                        message: 'O valor deve ser positivo.'
                    ),
                ],
            ]);

            $builder->addEventListener(FormEvents::PRE_SET_DATA, function (FormEvent $event) {
                /** @var SizeableInterface|null $data */
                $data = $event->getData();
                if ($data && null === $data->getPriceModifierCents()) {
                    $data->setPriceModifierCents(0);
                }
            });
    }

    public function finishView(FormView $view, FormInterface $form, array $options): void
    {
        // data-pattern para 'name'
        $view['name']->vars['attr']['data-pattern'] = json_encode([
            'pattern' => "^$|^[A-Za-zÀ-ÿ0-9][A-Za-zÀ-ÿ0-9 .,'\-()]{1,25}[A-Za-zÀ-ÿ0-9)]$",
            'message' => 'Descrição inválido!',
            'feedback-id' => FormIdHelper::feedbackId($view['name']->vars['id'])
        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

        // data-pattern para 'abbreviation'
        $view['abbreviation']->vars['attr']['data-pattern'] = json_encode([
            'pattern' => "^[A-Za-z0-9 ,.-]{1,5}$",
            'message' => 'Abreviação inválida!',
            'feedback-id' => FormIdHelper::feedbackId($view['abbreviation']->vars['id'])
        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => SizeableInterface::class,
        ]);
    }
}