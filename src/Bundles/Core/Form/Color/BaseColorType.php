<?php

namespace App\Bundles\Core\Form\Color;

use App\Bundles\Core\Entity\Contract\ColorableInterface;
use App\Helper\FormIdHelper;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\ColorType;
use Symfony\Component\Form\Extension\Core\Type\MoneyType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\Form\FormEvent;
use Symfony\Component\Form\FormEvents;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\Form\FormView;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints as Assert;
use Symfony\Component\Validator\Constraints\GreaterThanOrEqual;

class BaseColorType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('name', TextType::class, [
                'label' => 'Nome da cor',
                'attr' => [
                    'placeholder' => 'Ex: Azul Marinho, Verde-Limão',
                    'data-color-name' => '',
                    'maxlength' => 25
                ],
                'constraints' => [
                    new Assert\NotBlank(message: 'Informe o nome da cor.'),
                    new Assert\Length(
                        max: 25,
                        maxMessage: 'O nome da cor deve ter no máximo {{ limit }} caracteres.'
                    ),
                    // Regex Amigável: Aceita acentos, espaços e símbolos comuns no meio do texto
                    new Assert\Regex(
                        pattern: "/^[\wÀ-ÿ0-9\s.,'\-()\/]{1,25}$/u",
                        message: 'O nome contém caracteres não permitidos.'
                    ),
                ],
            ])
            ->add('hex', ColorType::class, [
                'label' => 'Cor (Visual)',
                'attr' => ['data-color-picker' => ''],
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
                /** @var ColorableInterface|null $data */
                $data = $event->getData();
                if ($data && null === $data->getPriceModifierCents()) {
                    $data->setPriceModifierCents(0);
                }
            });
    }

    public function finishView(FormView $view, FormInterface $form, array $options): void
    {
        // Centraliza a lógica de feedback para o campo 'name' (nome da cor)
        $view['name']->vars['attr']['data-pattern'] = json_encode([
            'pattern' => "^[A-Za-zÀ-ÿ0-9\s.,'\-()\/]{1,25}$",
            'message' => 'Nome da cor inválido!',
            'feedback-id' => FormIdHelper::feedbackId($view['name']->vars['id'])
        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => ColorableInterface::class,
        ]);
    }
}