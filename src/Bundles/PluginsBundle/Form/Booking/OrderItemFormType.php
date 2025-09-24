<?php

namespace App\Bundles\PluginsBundle\Form\Booking;

use App\Bundles\PluginsBundle\Entity\Booking\BookableItem;
use App\Bundles\PluginsBundle\Entity\Booking\Catalog;
use App\Bundles\PluginsBundle\Validator\Constraints\MaxQuantityForKilogram;
use App\Bundles\PluginsBundle\Validator\Constraints\MaxQuantityForUnit;
use App\Form\Type\ColorSelectType;
use App\Form\Type\SizeSelectType;
use NumberFormatter;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\Form\Extension\Core\Type\HiddenType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\Form\FormView;
use Symfony\Component\OptionsResolver\OptionsResolver;

class OrderItemFormType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        /** @var BookableItem $bookableItem */
        $bookableItem = $options['bookable_item'];

        /** @var Catalog $catalog */
        $catalog = $options['catalog'];

        // Campo para o item reservável passado como HiddenType
        $builder->add('bookableItem', HiddenType::class, [
            'data' => $bookableItem->getId(),
        ]);

        // Campo para o catalog passado como HiddenType
        $builder->add('catalog', HiddenType::class, [
            'data' => $catalog->getId(),
        ]);

        $isKilogram = $bookableItem->getUnitType()->isKilogram();
        $optionsArray = [];
        $step = $bookableItem->getMinQuantity();
        $maxOptions = 6;
        $currentQuantity = $step;

        for ($i = 0; $i < $maxOptions; $i++) {
            if ($currentQuantity <= $bookableItem->getMaxQuantity()) {
                $label = $isKilogram
                    ? ' kg'
                    : sprintf('unidade%s', $currentQuantity > 1 ? 's' : '');
                $labelKay = sprintf('%s %s', $this->formatValueForDisplay($currentQuantity, $isKilogram ? 3 : 0), $label);

                // formato label => valor
                $optionsArray[$labelKay] = $currentQuantity;
                $currentQuantity += $step;
            }
        }

        if ($bookableItem->getMaxQuantity() > $currentQuantity - $step) {
            $label = sprintf(
                'Mais de %s%s...',
                $this->formatValueForDisplay($currentQuantity - $step, $isKilogram ? 3 : 0),
                $isKilogram ? ' kg' : ' unidades'
            );
            $optionsArray[$label] = 'custom';
        }

        $builder->add('quantity', ElSelectType::class, [
            'choices' => $optionsArray,
            'label' => 'Quantidade',
            'required' => true,
        ])
            ->add('customQuantity', TextType::class, [
                'label' => 'Quantidade personalizada',
                'required' => false,
                'attr' => [
                    'data-max' => $bookableItem->getMaxQuantity(),
                    'data-min' => $bookableItem->getMinQuantity(),
                    'minlength' => 1,
                    'maxlength' => 10
                ],
                'constraints' => [
                    new MaxQuantityForKilogram(
                        max: $bookableItem->getMaxQuantity(),
                        maxMessage: 'A quantidade não pode exceder {{ max }}.'
                    ),
                    new MaxQuantityForUnit(
                        max: (float)$bookableItem->getMaxQuantity(),
                        maxMessage: 'A quantidade não pode exceder {{ max }}.'
                    ),
                ],
                'data' => $this->formatValueForDisplay(($bookableItem->getMinQuantity() * $maxOptions + $step), $isKilogram ? 3 : 0),
                'help' => sprintf("Você pode comprar até %s", $this->formatValueForDisplay($bookableItem->getMaxQuantity(), $isKilogram ? 3 : 0) . ($isKilogram ? ' kg' : ' unidades'))
            ]);

        // Adiciona o campo de cores se o catálogo e o item permitirem
        if ($catalog->getSettings()->getHasColors() && !$bookableItem->getColors()->isEmpty()) {
            $choices = $bookableItem->getColors()->toArray();
            $builder->add('bookableItemColor', ColorSelectType::class, [
                'label' => false, // O label é tratado no template do widget
                'required' => true,
                'choices' => $choices,
                'data' => $bookableItem->getColors()->first()
            ]);
        }

        // Adiciona o campo de tamanhos se o catálogo e o item permitirem
        if ($catalog->getSettings()->getHasSizes() && !$bookableItem->getSizes()->isEmpty()) {
            $choices = $bookableItem->getSizes()->toArray();
            $builder->add('bookableItemSize', SizeSelectType::class, [
                'label' => false, // O label é tratado no template do widget'
                'required' => true,
                'choices' => $choices,
                'data' => $bookableItem->getSizes()->first()
            ]);
        }
    }

    /**
     * Converte um valor float para uma string formatada para exibição em pt_BR.
     *
     * @param float $value O valor float a ser formatado.
     * @return string A string formatada.
     */
    function formatValueForDisplay(float $value, int $decimals = 3): string
    {
        // Cria um formatador para a localidade 'pt_BR' (português do Brasil)
        $formatter = new NumberFormatter('pt_BR', NumberFormatter::DECIMAL);
        
        // Define o número de casas decimais a exibição corretamente
        $formatter->setAttribute(NumberFormatter::MIN_FRACTION_DIGITS, $decimals);
        $formatter->setAttribute(NumberFormatter::MAX_FRACTION_DIGITS, $decimals);
        
        return $formatter->format($value);
    }

    public function finishView(FormView $view, FormInterface $form, array $options): void
    {
        /** @var BookableItem $bookableItem */
        $bookableItem = $options['bookable_item'];
        
        $unitType = $bookableItem->getUnitType();
        if($unitType->isKilogram()){
            $view['customQuantity']->vars['attr']['data-unit-type'] = 'kilogram';
        }else{
            $view['customQuantity']->vars['attr']['data-unit-type'] = 'unit';
        }
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => null,//OrderItem::class,
            'bookable_item' => null,
            'catalog' => null,
        ]);
        
        $resolver->setRequired('bookable_item');
        $resolver->setRequired('catalog');
    }
}