<?php

namespace App\Validator\Constraints;

use App\Bundles\PluginsBundle\Form\Booking\DTO\CheckoutData;
use App\Enum\DeliveryType;
use App\Bundles\Workspace\CommercialBundle\Entity\CommercialAddress;
use App\DTO\OrderManagementData;
use Symfony\Component\Validator\Constraint;
use Symfony\Component\Validator\ConstraintValidator;
use Symfony\Component\Form\FormInterface;

class ValidPickupSelectionValidator extends ConstraintValidator
{
    public function validate($object, Constraint $constraint): void
    {
        if (!$object instanceof CheckoutData && !$object instanceof OrderManagementData) {
            return;
        }
        
        /** @var FormInterface $form */
        $form = $this->context->getObject();

        $deliveryType = $object->deliveryType ?? null;
        $pickupLocation = $form->has('pickupLocation')
            ? $form->get('pickupLocation')->getData()
            : null;

        // Verifica se foi escolhido "retirada"
        if ($deliveryType === DeliveryType::PICKUP) {
            // Nenhum endereço selecionado
            if (!$pickupLocation instanceof CommercialAddress) {
                $this->context->buildViolation($constraint->missingAddressMessage)
                    ->atPath('pickupLocation')
                    ->addViolation();
                return;
            }

            // Endereço inválido (não está na lista de opções)
            $allowedAddresses = array_map(fn($a) => $a->getId(), $form->getConfig()->getOption('pickup_addresses')->toArray());
            if (!in_array($pickupLocation->getId(), $allowedAddresses, true)) {
                $this->context->buildViolation($constraint->invalidAddressMessage)
                    ->atPath('pickupLocation')
                    ->addViolation();
            }
        }
    }
}
