<?php

namespace App\Bundles\PluginsBundle\Form\Booking;

use App\Bundles\PluginsBundle\Entity\Booking\Booking;
use App\Bundles\PluginsBundle\Enum\Booking\DeliveryMethod;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\EnumType;
use Symfony\Component\Form\Extension\Core\Type\NumberType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints\GreaterThan;
use Symfony\Component\Validator\Constraints\NotNull;

class BookingType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('quantity', NumberType::class, [
                'label' => 'Quantidade',
                'html5' => true,
                'attr' => [
                    'placeholder' => 'Informe a quantidade',
                    'min' => 1,
                ],
                'constraints' => [
                    new NotNull(['message' => 'A quantidade é obrigatória.']),
                    new GreaterThan([
                        'value' => 0,
                        'message' => 'A quantidade deve ser maior que zero.',
                    ]),
                ],
            ])
            ->add('deliveryMethod', EnumType::class, [
                'label' => 'Método de Entrega',
                'class' => DeliveryMethod::class,
                'choice_label' => fn (DeliveryMethod $choice) => $choice->getTranslatedName(),
                'constraints' => [
                    new NotNull(['message' => 'O método de entrega é obrigatório.']),
                ],
            ])
        ;
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => Booking::class,
        ]);
    }
}
