<?php

namespace App\Bundles\Plugins\Booking\Form;

use App\Bundles\Core\Service\Platform\QuantityProcessor;
use App\Bundles\Plugins\Booking\Dto\ShoppingListItemDto;
use App\Bundles\Plugins\Booking\Entity\Booking;
use App\Bundles\Plugins\Booking\Entity\Item;
use App\Bundles\Plugins\Booking\Service\BookingQuantityHelper;
use App\Form\Type\ColorSelectType;
use App\Form\Type\ElSelectType;
use App\Form\Type\SizeSelectType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\SubmitType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\OptionsResolver\OptionsResolver;

class ShoppingListItemType extends AbstractType
{
    public function __construct(
        private readonly QuantityProcessor $quantityProcessor,
        private readonly BookingQuantityHelper $quantityHelper
    ) {}

    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        /** @var Item $item */
        $item = $options['item'];
        $booking = $options['booking'];
        $quantityChoices = $this->quantityHelper->generateQuantityChoices($item);

        // --- QUANTIDADE (SELECT) ---
        $builder->add('quantity', ElSelectType::class, [
            'choices' => $quantityChoices,
            'disabled' => empty($quantityChoices),
            'label' => 'Quantidade',
            'required' => true,
        ]);

        // --- QUANTIDADE PERSONALIZADA ---
        $unitLabelText = $item->getUnitType()->isKilogram() ? ' kg' : ' un';
        $maxFormatted = $this->quantityProcessor->formatFromInteger($item->getEffectiveMaxQuantity(), $item->getUnitType());

        $builder->add('customQuantity', TextType::class, [
            'label' => 'Quantidade personalizada',
            'required' => false,
            'disabled' => empty($quantityChoices),
            'attr' => [
                'data-max' => $item->getUnitType()->isKilogram() ? $item->getEffectiveMaxQuantity() / 1000 : $item->getEffectiveMaxQuantity(),
                'data-min' => $item->getUnitType()->isKilogram() ? $item->getMinQuantity() / 1000 : $item->getMinQuantity(),
                'data-unit-type' => $item->getUnitType()->value
            ],
            'help' => sprintf("Você pode comprar até %s%s", $maxFormatted, $unitLabelText)
        ]);

        // Cores e Tamanhos
        $this->addVariationFields($builder, $item, $booking);

        // Botao submit
        $builder->add('submit', SubmitType::class, [
            'label' => 'Adicionar à lista',
            'disabled' => empty($quantityChoices)
        ]);
    }

    private function addVariationFields(FormBuilderInterface $builder, Item $item, Booking $booking): void
    {

        if ($booking->hasColors() && !$item->getColors()->isEmpty()) {
            $builder->add('color', ColorSelectType::class, [
                'label' => false,
                'choices' => $item->getColors()->toArray()
            ]);
        }

        if ($booking->hasSizes() && !$item->getSizes()->isEmpty()) {
            $builder->add('size', SizeSelectType::class, [
                'label' => false,
                'choices' => $item->getSizes()->toArray()
            ]);
        }
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => ShoppingListItemDto::class,
            'item' => null,
            'booking' => null,
        ]);
        
        $resolver->setRequired('item');
        $resolver->setRequired('booking');
    }
}