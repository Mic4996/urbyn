<?php

namespace App\Bundles\PaymentBundle\Contract;

use App\Bundles\OrderBundle\Entity\Interface\StockableItemInterface;
use App\Enum\UnitType;

/**
 * Interface para entidades que representam itens pagáveis.
 * 
 * Essa interface garante que diferentes módulos (como pedidos, assinaturas,
 * ou upgrades) possam fornecer informações consistentes ao sistema de pagamento.
 */
interface PayableItemInterface extends StockableItemInterface
{
    /**
     * Retorna o nome do item (usado no checkout).
     */
    public function getItemName(): string;

    /**
     * Retorna a quantidade (ex: 1 unidade, 2 horas, etc).
     */
    public function getQuantity(): int;

    /**
     * Retorna o preço unitário em BRL.
     */
    public function getUnitPriceCents(): int;

    /**
     * Retorna o subtotal (quantidade × preço unitário).
     */
    public function getSubtotalCents(): int;

    /**
     * Retorna uma breve descrição do item (opcional, usado em gateways que aceitam descrição).
     */
    public function getItemDescription(): ?string;
    public function getUnitType(): UnitType;
}
