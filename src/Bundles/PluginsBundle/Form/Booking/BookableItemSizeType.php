<?php

namespace App\Bundles\PluginsBundle\Form\Booking;

use App\Bundles\PluginsBundle\Entity\Booking\BookableItemSize;
use App\Helper\FormIdHelper;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\Form\FormView;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints\Length;
use Symfony\Component\Validator\Constraints\NotBlank;
use Symfony\Component\Validator\Constraints\Regex;

class BookableItemSizeType extends AbstractType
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
                    'maxlength' => 20
                ],
                'constraints' => [
                    //new NotBlank(message: 'Por favor, informe um nome para o tamanho.'),
                    new Length(
                        max: 20,
                        maxMessage: 'O nome do tamanho deve ter no máximo {{ limit }} caracteres.'
                    ),
                    new Regex(
                        pattern: "/^$|^[A-Za-zÀ-ÿ0-9][A-Za-zÀ-ÿ0-9 .,'\-()]{0,18}[A-Za-zÀ-ÿ0-9)]$/u",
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
                    'maxlength' => 5
                ],
                'constraints' => [
                    new NotBlank(message: 'Por favor, informe a abreviação do tamanho.'),
                    new Length(
                        max: 5,
                        maxMessage: 'A abreviação deve ter no máximo {{ limit }} caracteres.'
                    ),
                    new Regex(
                        pattern: "/^[A-Za-z0-9 ,.-]{1,5}$/",
                        message: 'Use apenas letras, números e os caracteres . , -'
                    ),
                ],
            ]);
    }

    public function finishView(FormView $view, FormInterface $form, array $options): void
    {
        // data-pattern para 'name'
        $view['name']->vars['attr']['data-pattern'] = json_encode([
            'pattern' => "^$|^[A-Za-zÀ-ÿ0-9][A-Za-zÀ-ÿ0-9 .,'\-()]{0,18}[A-Za-zÀ-ÿ0-9)]$",
            'message' => 'Nome inválido! Use apenas letras, números e os caracteres . , \' - ( )',
            'feedback-id' => FormIdHelper::feedbackId($view['name']->vars['id'])
        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

        // data-pattern para 'abbreviation'
        $view['abbreviation']->vars['attr']['data-pattern'] = json_encode([
            'pattern' => "^[A-Za-z0-9 ,.-]{1,5}$",
            'message' => 'Abreviação inválida! Use apenas letras, números e os caracteres . , -',
            'feedback-id' => FormIdHelper::feedbackId($view['abbreviation']->vars['id'])
        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => BookableItemSize::class,
        ]);
    }
}
