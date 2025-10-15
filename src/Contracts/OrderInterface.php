<?php

namespace App\Contracts;

use App\Enum\DeliveryType;
use App\Enum\PaymentMethod;

interface OrderInterface
{
    // Identificação
    public function getId(): ?int;

    // Totais
    public function getSubtotal(): float;
    public function getTotal(): float;
    public function getItemsCount(): int;

    // Entrega
    public function getDeliveryType(): ?DeliveryType;
    public function setDeliveryType(?DeliveryType $type): self;
    public function getDeliveryTypeFee(): float;

    // Pagamento
    public function getPaymentMethod(): ?PaymentMethod;
    public function setPaymentMethod(?PaymentMethod $method): self;
}
