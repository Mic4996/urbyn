<?php

namespace App\Bundles\Core\Form\Traits;

use App\Bundles\Core\Dto\Order\DeliveryOption;
use App\Bundles\Core\Entity\Workspace\Address;
use App\Bundles\Core\Enum\Order\DeliveryType;
use App\Entity\UserAddress;
use Symfony\Component\Form\CallbackTransformer;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\FormBuilderInterface;

trait LogisticSectionTrait {

    private function addLogisticSection(
        FormBuilderInterface $builder, 
        array $deliveryTypes,
        array $pickupAddresses,
        array $userAddresses,
        bool $disableForm = false
    ): void {
    
        $builder->add('deliveryType', ChoiceType::class, [
            'label' => 'Tipo de Logistica',
            'choices' => $deliveryTypes,
            'disabled' => $disableForm,
            'choice_value' => fn(?DeliveryOption $opt) => $opt?->getType()->value,
            'choice_label' => fn(DeliveryOption $opt) => $opt->getLabel(),
            'expanded' => true,
            'multiple' => false,
            'choice_attr' => fn(DeliveryOption $opt) => [
                'data-cost' => $opt->getFeeCents(),
                'data-description' => $opt->getDescription(),
                'data-icon' => $opt->getIcon(),
                'class' => 'hidden',
            ],
        ]);

        $builder->get('deliveryType')->addModelTransformer(new CallbackTransformer(
            // Transform: Do DTO para o Form (O DTO tem o Enum, precisamos achar o objeto Option correspondente)
            function (?DeliveryType $enumFromDto) use ($deliveryTypes): ?DeliveryOption {
                if (!$enumFromDto) return null;
                foreach ($deliveryTypes as $option) {
                    if ($option->getType() === $enumFromDto) return $option;
                }
                return null;
            },
            // Reverse Transform: Do Form para o DTO (O Form tem o objeto Option, precisamos extrair o Enum)
            function (?DeliveryOption $optionFromForm): ?DeliveryType {
                return $optionFromForm?->getType();
            }
        ));

        $builder->add('pickupLocation', ChoiceType::class, [
            'label' => 'Onde você vai retirar?',
            'choices' => $pickupAddresses,
            'disabled' => empty($pickupAddresses) || $disableForm,
            'choice_label' => fn(Address $addr) => sprintf("%s (%s)", $addr->getName(), $addr->getFormattedAddress()),
            'choice_value' => fn(?Address $addr) => $addr ? (string) $addr->getId() : '',
            'expanded' => true,  // Renderiza como radios/checkboxes
            'multiple' => false, // Garante que seja apenas uma escolha (Radio)
            'required' => false,
            'placeholder' => false, // Removido placeholder pois radios não usam
        ]);

        // Transformer para Local de Retirada
        $builder->get('pickupLocation')->addModelTransformer(new CallbackTransformer(
            // Transform: Texto do Banco -> Objeto para o Form
            function ($addressText) use ($pickupAddresses) {
                if (!$addressText) return null;
                // Procura nas opções disponíveis qual delas tem o endereço formatado igual ao do banco
                foreach ($pickupAddresses as $addr) {
                    if ($addr->getFormattedAddress() === $addressText) return $addr;
                }
                return null;
            },
            // Reverse Transform: Objeto selecionado -> Texto para o Service
            function ($addressObject) {
                return $addressObject instanceof Address ? $addressObject : null;
            }
        ));

        $builder->add('userDeliveryAddress', ChoiceType::class, [
            'label' => 'Entregar em qual endereço?',
            'choices' => $userAddresses,
            'disabled' => empty($userAddresses) || $disableForm,
            'choice_label' => fn(UserAddress $addr) => $addr->getFormattedAddress(),
            'choice_value' => fn(?UserAddress $addr) => $addr ? (string) $addr->getId() : '',
            'expanded' => true,
            'multiple' => false,
            'required' => false,
            'placeholder' => false,
        ]);

        // Transformer para Endereço de Entrega
        $builder->get('userDeliveryAddress')->addModelTransformer(new CallbackTransformer(
            function ($addressText) use ($userAddresses) {
                if (!$addressText) return null;
                foreach ($userAddresses as $addr) {
                    if ($addr->getFormattedAddress() === $addressText) return $addr;
                }
                return null;
            },
            function ($addressObject) {
                return $addressObject instanceof UserAddress ? $addressObject : null;
            }
        ));
    }
}