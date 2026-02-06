<?php

namespace App\Bundles\Core\Service\Order;

use App\Bundles\Core\Contracts\Order\OrderInterface;
use App\Bundles\Core\Enum\Order\DeliveryType;
/**
 * @deprecated
 */
class OrderPricingManager
{
    public function __construct(
        protected readonly ?OrderInterface $order = null
    ) {}

    /**
     * Nomes amigáveis para o Frontend/FormBuilder
     */
    public function getCostNameByDeliveryType(DeliveryType $deliveryType): string
    {
        return match ($deliveryType) {
            DeliveryType::DELIVERY => 'Taxa de Entrega',
            DeliveryType::PICKUP => 'Retirada no Local',
            default => 'Custo Logístico',
        };
    }

    /**
     * Subtotal bruto dos itens (preço * quantidade)
     */
    public function calculateItemsSubtotal(): float
    {
        if (!$this->order) return 0.0;
        
        $subtotal = 0.0;
        foreach ($this->order->getItems() as $item) {
            $subtotal += (float) $item->getSubtotal();
        }
        
        return round($subtotal, 2);
    }

    /**
     * Total Final: Subtotal + Taxa de Entrega atual
     */
    public function calculateTotal(): float
    {
        if (!$this->order) return 0.0;
        return round($this->calculateItemsSubtotal() + $this->order->getDeliveryTypeFee(), 2);
    }

    public function getItemsCount(): int
    {
        return $this->order ? $this->order->getItemsCount() : 0;
    }
}