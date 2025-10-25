<?php

namespace App\Bundles\PluginsBundle\Form\Booking\DTO;

use App\Enum\DeliveryType;
use App\Enum\PaymentMethod;

class CheckoutData
{
    public DeliveryType $deliveryType = DeliveryType::DELIVERY;
    public PaymentMethod $paymentMethod = PaymentMethod::PIX_MANUAL;
    
    public ?string $notes = null; // Observações para o pedido

    public ?string $pickupAddressText = null; // Endereço de retirada formatado
}
