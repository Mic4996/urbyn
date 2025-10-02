<?php

namespace App\Bundles\PluginsBundle\Form\Booking\DTO;

use App\Bundles\PluginsBundle\Enum\Booking\DeliveryType;
use App\Bundles\PluginsBundle\Enum\Booking\PaymentMethod;
use App\Entity\User;
use App\Entity\UserAddress;

/**
 * Data Transfer Object (DTO) para o formulário de Checkout.
 * Agrega dados do User, UserAddress e as escolhas de pagamento/entrega.
 */
class CheckoutData
{
    //public ?string $fullName = null;
    //public ?string $email = null;
    //public ?string $phone = null;

    //public ?UserAddress $address = null;

    public DeliveryType $deliveryType = DeliveryType::DELIVERY;
    public PaymentMethod $paymentMethod = PaymentMethod::PIX_MANUAL;
    
    public ?string $notes = null; // Observações para o pedido

    /**
     * Popula o DTO a partir da entidade User.
     */
    public static function fromUser(User $user): self
    {
        $dto = new self();
        //$dto->fullName = $user->getFullName();
        //$dto->email = $user->getEmail();
        //$dto->phone = $user->getPhone();
        //$dto->address = $user->getAddress();
        
        // Defina valores padrão se necessário
        
        return $dto;
    }
}
