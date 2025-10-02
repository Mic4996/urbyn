<?php

namespace App\Bundles\PluginsBundle\Form\Booking;

use App\Bundles\PluginsBundle\Entity\Booking\BookableItem;
use App\Bundles\PluginsBundle\Entity\Booking\Catalog;
use App\Bundles\PluginsBundle\Validator\Constraints\MaxQuantityForKilogram;
use App\Bundles\PluginsBundle\Validator\Constraints\MaxQuantityForUnit;
use App\Bundles\PluginsBundle\Validator\Constraints\MinQuantityForKilogram;
use App\Bundles\PluginsBundle\Validator\Constraints\MinQuantityForUnit;
use App\Bundles\PluginsBundle\Validator\Constraints\QuantityAvailable;
use App\Form\Type\ColorSelectType;
use App\Form\Type\ElSelectType;
use App\Form\Type\SizeSelectType;
use App\Helper\NumberHelper;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\Form\Extension\Core\Type\HiddenType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\OptionsResolver\OptionsResolver;

class OrderItemFormType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        /** @var BookableItem $bookableItem */
        $bookableItem = $options['bookable_item'];

        /** @var Catalog $catalog */
        $catalog = $options['catalog'];

        // --- CAMPOS DE DADOS ESCONDIDOS ---
        $builder
            ->add('bookableItem', HiddenType::class, ['data' => $bookableItem->getId()])
            ->add('catalog', HiddenType::class, ['data' => $catalog->getId()])
            // unitType usado pelo validador, não mapeado
            ->add('unitType', HiddenType::class, ['data' => $bookableItem->getUnitType()->value, 'mapped' => false]);


        // --- PREPARAÇÃO DA LÓGICA DE QUANTIDADE ---
        $isKilogram = $bookableItem->getUnitType()->isKilogram();
        $decimals = $isKilogram ? 3 : 0;
        $maxQuantity = $bookableItem->getMaxQuantity();
        $minQuantity = $bookableItem->getMinQuantity();

        $optionsArray = [];
        $step = $minQuantity;
        $maxOptions = 6;
        $currentQuantity = $step;

        // --- GERAÇÃO DAS OPÇÕES DE SELECT ---
        for ($i = 0; $i < $maxOptions; $i++) {
            if ($currentQuantity <= $maxQuantity) {
                $unitLabel = $isKilogram ? ' kg' : sprintf('unidade%s', $currentQuantity > 1 ? 's' : '');
                
                // Usando NumberHelper::formatDecimalForDisplay
                $labelKey = sprintf(
                    '%s %s', 
                    NumberHelper::formatDecimalForDisplay($currentQuantity, $decimals), 
                    $unitLabel
                );

                $optionsArray[$labelKey] = $currentQuantity;
                $currentQuantity += $step;
            }
        }

        // Adiciona a opção "Customizada" (Se houver espaço)
        if ($maxQuantity > $currentQuantity - $step) {
            $label = sprintf(
                'Mais de %s%s...',
                NumberHelper::formatDecimalForDisplay($currentQuantity - $step, $decimals),
                $isKilogram ? ' kg' : ' unidades'
            );
            $optionsArray[$label] = 'custom';
        }

        $builder->add('quantity', ElSelectType::class, [
            'choices' => $optionsArray,
            'label' => 'Quantidade',
            'required' => true,
        ]);


        // --- CAMPO DE QUANTIDADE PERSONALIZADA (customQuantity) ---
        $initialValueCalc = ($minQuantity * $maxOptions + $step); 
        $initialValue = ($initialValueCalc > $maxQuantity) ? $maxQuantity : $initialValueCalc;
        
        $maxQuantityFormatted = NumberHelper::formatDecimalForDisplay($maxQuantity, $decimals);
        $unitLabelText = $isKilogram ? ' kg' : ' unidades';
        
        $builder->add('customQuantity', TextType::class, [
            'label' => 'Quantidade personalizada',
            'required' => false,
            
            'attr' => [
                'data-max' => $maxQuantity,
                'data-min' => $minQuantity,
                'minlength' => 1,
                'maxlength' => 10,
                'data-unit-type' => $isKilogram ? 'kilogram' : 'unit'
            ],
            
            // Restrições
            'constraints' => [
                new QuantityAvailable(
                    minKg: $minQuantity,
                    maxKg: $maxQuantity,
                    minKgMessage: 'A quantidade não deve ser menor que {{ minKg }} kg.',
                    maxKgMessage: 'A quantidade não deve ser maior que {{ maxKg }} kg.',
                    minUnit: $minQuantity,
                    maxUnit: $maxQuantity,
                    minUnitMessage: 'A quantidade não deve ser menor que {{ minUnit }} un.',
                    maxUnitMessage: 'A quantidade não deve ser maior que {{ maxUnit }} un.'
                ),
            ],
            
            // Dados e Ajuda
            'data' => NumberHelper::formatDecimalForDisplay($initialValue, $decimals),
            'help' => sprintf("Você pode comprar até %s", $maxQuantityFormatted . $unitLabelText)
        ]);

        // --- CAMPOS DE VARIAÇÃO (Cores e Tamanhos) ---
        if ($catalog->getSettings()->getHasColors() && !$bookableItem->getColors()->isEmpty()) {
            $builder->add('bookableItemColor', ColorSelectType::class, [
                'label' => false,
                'required' => true,
                'choices' => $bookableItem->getColors()->toArray(),
                'data' => $bookableItem->getColors()->first()
            ]);
        }

        if ($catalog->getSettings()->getHasSizes() && !$bookableItem->getSizes()->isEmpty()) {
            $builder->add('bookableItemSize', SizeSelectType::class, [
                'label' => false,
                'required' => true,
                'choices' => $bookableItem->getSizes()->toArray(),
                'data' => $bookableItem->getSizes()->first()
            ]);
        }
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => null,
            'bookable_item' => null,
            'catalog' => null,
        ]);
        
        $resolver->setRequired('bookable_item');
        $resolver->setRequired('catalog');
    }
}