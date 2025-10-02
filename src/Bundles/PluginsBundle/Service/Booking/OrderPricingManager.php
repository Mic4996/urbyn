<?php

namespace App\Bundles\PluginsBundle\Service\Booking;

use App\Bundles\PluginsBundle\Entity\Booking\BookingPluginSettings;
use App\Bundles\PluginsBundle\Entity\Booking\Order;
use App\Bundles\PluginsBundle\Entity\Booking\OrderItem;
use App\Bundles\PluginsBundle\Enum\Booking\DeliveryType;
use App\Helper\NumberHelper;

/**
 * Gerenciador de Precificação e Sumário do Pedido.
 * * Responsável por calcular valores (subtotal, taxas, total) e verificar a disponibilidade 
 * logística do pedido, liberando a entidade Order dessa responsabilidade.
 */
class OrderPricingManager
{
    private readonly Order $order;
    
    /**
     * Construtor que recebe e armazena a instância da Order.
     *
     * @param Order $order O pedido a ser gerenciado e calculado.
     */
    public function __construct(Order $order)
    {
        $this->order = $order;
    }


    /**
     * Obtém o nome do custo logístico para o FormBuilder (data-cost-label).
     * * @param DeliveryType $deliveryType
     * @return string
     */
    public function getCostNameByDeliveryType(DeliveryType $deliveryType): string
    {
        if ($deliveryType === DeliveryType::DELIVERY) {
            return 'Taxa de Entrega';
        }
        
        if ($deliveryType === DeliveryType::PICKUP) {
            return 'Retirada no Local';
        }

        return 'Custo Logístico';
    }

    /**
     * Obtém o valor do custo logístico em float bruto (data-cost-value).
     * * @param DeliveryType $deliveryType
     * @return float
     */
    public function getRawCostAmountByDeliveryType(DeliveryType $deliveryType): float
    {
        if ($deliveryType === DeliveryType::DELIVERY && $this->isDeliveryAvailable()) {
            return $this->getDeliveryFeeFromCatalogSettings();
        }

        return 0.00;
    }

    /**
     * Obtém o total do pedido APÓS aplicar o custo de um DeliveryType específico (data-total-after-cost).
     * * @param DeliveryType $deliveryType
     * @return float
     */
    public function getRawTotalAfterCostByDeliveryType(DeliveryType $deliveryType): float
    {
        $baseTotal = $this->calculateItemsSubtotal();

        if ($deliveryType === DeliveryType::DELIVERY && $this->isDeliveryAvailable()) {
            return round($baseTotal + $this->getDeliveryFeeFromCatalogSettings(), 2);
        }
        
        // Retirada é sempre o subtotal dos itens
        return round($baseTotal, 2);
    }

    /**
     * Obtém o total do pedido ANTES de aplicar qualquer custo logístico (data-total-before-cost).
     * Equivalente ao subtotal.
     * * @return float
     */
    public function getRawTotalBeforeCost(): float
    {
        return $this->calculateItemsSubtotal();
    }

    /**
     * Retorna o subtotal APENAS dos itens do pedido (antes da taxa de entrega).
     *
     * @return float O subtotal dos itens, arredondado para 2 casas decimais.
     */
    public function calculateItemsSubtotal(): float
    {
        $subtotal = 0.0;
        
        /** @var OrderItem $item */
        foreach ($this->order->getItems() as $item) { 
            // O OrderItem::getSubtotal deve retornar o (preço * quantidade)
            $subtotal += $item->getSubtotal();
        }
        
        return round($subtotal, 2);
    }

    /**
     * Retorna o valor da Taxa de Entrega, se aplicável, e 0.00 caso contrário.
     *
     * A taxa só é aplicada se o DeliveryType do pedido for 'DELIVERY' 
     * E se houver pelo menos um item que requer/permite entrega.
     *
     * @return float O valor da taxa de entrega.
     */
    public function calculateDeliveryFee(): float
    {
        if ($this->order->getDeliveryType() !== DeliveryType::DELIVERY) {
            return 0.00;
        }

        // 1. Verificar se a entrega é necessária, baseada nos itens
        if (!$this->isDeliveryAvailable()) {
            return 0.00;
        }

        // 2. Buscar o valor da taxa nas configurações do catálogo
        $deliveryFee = $this->getDeliveryFeeFromCatalogSettings(); 
        
        // Retorna a taxa arredondada
        return max(0.00, round($deliveryFee, 2));
    }

    /**
     *
     * Verifica se a taxa de entrega é zero, indicando que a entrega é "gratuita" para o cliente.
     *
     * @return bool True se a taxa de entrega for 0.00, false caso contrário.
     */
    public function isDeliveryFree(): bool
    {
        return $this->calculateDeliveryFee() === 0.00;
    }
    /**
     * Retorna a contagem total de itens no pedido.
     *
     * @return int A quantidade total de itens no pedido.
     */
    public function getItemsCount(): int
    {
        return $this->order->getItems()->count();
    }
    
    /**
     * Calcula o valor total do pedido, somando o subtotal dos itens e a taxa de entrega.
     *
     * @return float O total do pedido.
     */
    public function calculateTotal(): float
    {
        $total = $this->calculateItemsSubtotal() + $this->calculateDeliveryFee();
        
        // O total final deve ser arredondado para garantir precisão monetária.
        return round($total, 2);
    }
    
    /**
     * Verifica se TODOS os itens do pedido permitem retirada no local.
     * A retirada só é possível se não houver um único item que a proíba.
     * * @return bool
     */
    public function isPickupAvailable(): bool
    {
        if ($this->order->getItems()->isEmpty()) {
            return false;
        }

        /** @var OrderItem $item */
        foreach ($this->order->getItems() as $item) {
            // Se UM item não estiver disponível para retirada, a regra falha para o pedido
            if (!$item->getBookableItem()->isAvailableForPickup()) {
                return false;
            }
        }
        // Se a iteração terminar, todos os itens permitem retirada.
        return true;
    }
    
    /**
     * Verifica se TODOS os itens do pedido permitem entrega.
     * A entrega só é possível se não houver um único item que a proíba.
     * * @return bool
     */
    public function isDeliveryAvailable(): bool
    {
        if ($this->order->getItems()->isEmpty()) {
            return false;
        }

        /** @var OrderItem $item */
        foreach ($this->order->getItems() as $item) {
            // Se UM item não estiver disponível para entrega, a regra falha para o pedido
            if (!$item->getBookableItem()->isAvailableForDelivery()) {
                return false;
            }
        }
        // Se a iteração terminar, todos os itens permitem entrega.
        return true;
    }

    /**
     * Verifica se existe um conflito logístico insolúvel no pedido.
     * O conflito ocorre se houver um item que só pode ser ENTREGUE (não permite retirada) 
     * E um item que só pode ser RETIRADO (não permite entrega).
     *
     * @return bool Retorna true se houver conflito, bloqueando o checkout.
     */
    public function hasShippingTypeConflict(): bool
    {
        if ($this->order->getItems()->isEmpty()) {
            return false;
        }
        
        $requiresDeliveryOnly = false; // Exige Entrega e proíbe Retirada
        $requiresPickupOnly = false;   // Exige Retirada e proíbe Entrega
        
        /** @var OrderItem $item */
        foreach ($this->order->getItems() as $item) {
            $bookableItem = $item->getBookableItem();
            $canPickup = $bookableItem->isAvailableForPickup();
            $canDeliver = $bookableItem->isAvailableForDelivery();

            // Se o item não pode ser retirado, ele exige entrega (ou é inválido)
            if (!$canPickup) {
                $requiresDeliveryOnly = true;
            }

            // Se o item não pode ser entregue, ele exige retirada (ou é inválido)
            if (!$canDeliver) {
                $requiresPickupOnly = true;
            }

            // Se ambos os requisitos forem encontrados, o conflito é confirmado
            if ($requiresDeliveryOnly && $requiresPickupOnly) {
                return true;
            }
        }

        return false;
    }

    /**
     * Verifica se o DeliveryType fornecido é globalmente aplicável ao pedido (todos os itens o suportam).
     *
     * @param DeliveryType $deliveryType
     * @return bool
     */
    public function isDeliveryTypeGloballyAvailable(DeliveryType $deliveryType): bool
    {
        return match ($deliveryType) {
            DeliveryType::PICKUP => $this->isPickupAvailable(),
            DeliveryType::DELIVERY => $this->isDeliveryAvailable(),
            default => false,
        };
    }

    /**
     * Verifica se o valor subtotal dos itens do pedido atinge o valor mínimo configurado.
     */
    public function isMinimumOrderValueMet(): bool
    {
        $minimumValueConfig = (float) $this->getCatalogSettings()->getMinimumOrderValue();
        
        // Se não houver valor mínimo configurado (0.00), o requisito é sempre atendido.
        if ($minimumValueConfig <= 0.00) {
            return true;
        }

        // Obtém o subtotal atual do pedido (assumindo que o método Order::getItemsSubtotal() está correto)
        $currentSubtotal = $this->calculateItemsSubtotal();

        // Compara se o subtotal atual é maior ou igual ao valor mínimo
        return $currentSubtotal >= $minimumValueConfig;
    }

    /**
     * Retorna o valor mínimo do pedido configurado, formatado como float.
     */
    public function getMinimumOrderValue(): float
    {
        return (float) $this->getCatalogSettings()->getMinimumOrderValue();
    }
    
    /**
     * Busca a Taxa de Entrega das Configurações do Catálogo
     *
     * @return float
     */
    private function getDeliveryFeeFromCatalogSettings(): float
    {
        $settings = $this->getCatalogSettings();
        
        // Assumindo que o método getDeliveryFee() existe na entidade de Configuração do Catálogo
        return (float) $settings->getDeliveryFee() ?? 0.00;
    }

    private function getCatalogSettings(): BookingPluginSettings
    {
        $catalog = $this->order->getCatalog(); 
        
        // Proteção caso o catálogo não exista ou não tenha configurações
        if (!$catalog || !$catalog->getSettings()) {
            return new BookingPluginSettings();
        }
        
        // Obtém as configurações
        $settings = $catalog->getSettings();
        return $settings;
    }
}
