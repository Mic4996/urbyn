<?php

namespace App\Validator\Constraints;

use App\Bundles\Plugins\Booking\Form\DTO\CheckoutData;
use App\Bundles\Core\Enum\Order\DeliveryType;
use App\Bundles\Core\Entity\Workspace\Address;
use App\DTO\OrderManagementData;
use Doctrine\Common\Collections\Collection;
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
            if (!$pickupLocation instanceof Address) {
                $this->context->buildViolation($constraint->missingAddressMessage)
                    ->atPath('pickupLocation')
                    ->addViolation();
                return;
            }
            // Verifica se o endereço selecionado está na lista permitida
            $addressesOption = $form->getConfig()->getOption('pickup_addresses');

            // Convertemos para array com segurança
            $allowedCollection = $addressesOption instanceof Collection 
                ? $addressesOption->toArray() 
                : (array) $addressesOption;

            $allowedIds = array_map(fn($a) => $a->getId(), $allowedCollection);

            if (!in_array($pickupLocation->getId(), $allowedIds, true)) {
                $this->context->buildViolation($constraint->invalidAddressMessage)
                    ->atPath('pickupLocation')
                    ->addViolation();
            }
        }
    }
}
