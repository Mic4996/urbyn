<?php

namespace App\Contracts;

use App\Enum\DeliveryType;
use App\Enum\PaymentMethod;
use Doctrine\Common\Collections\Collection;

interface OrderInterface
{
    // Identificação
    public function getId(): ?int;
    
    // Rotas
    public function getManagerDetailRoute(): string;
    public function getClientDetailRoute(): string;

    // Items
    public function getItems(): Collection;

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
