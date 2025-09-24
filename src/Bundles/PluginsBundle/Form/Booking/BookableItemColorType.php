<?php

namespace App\Bundles\PluginsBundle\Form\Booking;

use App\Bundles\PluginsBundle\Entity\Booking\BookableItemColor;
use App\Helper\FormIdHelper;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\ColorType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\Form\FormView;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints\Length;
use Symfony\Component\Validator\Constraints\NotBlank;
use Symfony\Component\Validator\Constraints\Regex;

class BookableItemColorType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('name', TextType::class, [
                'label' => 'Nome da cor',
                'required' => true,
                'attr' => [
                    'data-color-name' => '',
                    'placeholder' => 'Nome da cor',
                    'minlength' => 1,
                    'maxlength' => 38
                ],
                'constraints' => [
                    new NotBlank(
                        message: 'Por favor, informe um nome para a cor.'
                    ),
                    new Length(
                        min: 1, 
                        max: 38, 
                        maxMessage: 'O nome da cor deve ter no máximo {{ limit }} caracteres.'
                    ),
                    new Regex(
                        pattern: "/^[A-Za-zÀ-ÿ0-9][A-Za-zÀ-ÿ0-9 .,'\-()]{1,38}[A-Za-zÀ-ÿ0-9)]$/u", 
                        message: 'Use apenas letras, números e os caracteres . , \' - ( ).'
                    ),
                ],
            ])
            ->add('hex', ColorType::class, [
                'label' => 'Código HEX',
                'required' => true,
                'attr' => [
                    'data-color-picker' => '',
                    'required' => 'required'
                ]
            ]);
    }

    public function finishView(FormView $view, FormInterface $form, array $options): void
    {
        $view['name']->vars['attr']['data-pattern'] = json_encode([
            'pattern' => "^[A-Za-zÀ-ÿ0-9][A-Za-zÀ-ÿ0-9 .,'\-()]{1,38}[A-Za-zÀ-ÿ0-9)]$",
            'message' => 'Nome inválido!. Use apenas letras, números e os caracteres . , \' - ( )',
            'feedback-id' => FormIdHelper::feedbackId($view['name']->vars['id'])
        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => BookableItemColor::class,
        ]);
    }
}
