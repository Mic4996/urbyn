<?php

namespace App\Bundles\Plugins\Booking\Form\DTO;

use App\Bundles\Core\Enum\Payment\PaymentFlow;
use App\Enum\DeliveryType;

class CheckoutData
{
    public DeliveryType $deliveryType = DeliveryType::DELIVERY;
    public PaymentFlow $paymentFlow = PaymentFlow::ONLINE;
    
    public ?string $notes = null; // Observações para o pedido

    public ?string $pickupAddressText = null; // Endereço de retirada formatado
}
