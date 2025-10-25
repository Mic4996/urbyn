<?php

namespace App\Bundles\PaymentBundle\DTO;

/**
 * Representa um item individual a ser pago em um gateway.
 * 
 * Pode ser usado tanto para pagamentos únicos (Stripe, Mercado Pago)
 * quanto para assinaturas ou cobranças compostas.
 */
class PaymentItem
{
    public function __construct(
        private string $name,
        private ?string $description,
        private int $unitAmount, // em centavos
        private int $quantity = 1,
    ) {}

    public function getName(): string
    {
        return $this->name;
    }

    public function getDescription(): ?string
    {
        return $this->description;
    }

    public function getUnitAmount(): int
    {
        return $this->unitAmount;
    }

    public function getQuantity(): int
    {
        return $this->quantity;
    }

    /**
     * Retorna o valor total do item (unitAmount * quantity)
     */
    public function getTotalAmount(): int
    {
        return $this->unitAmount * $this->quantity;
    }

    /**
     * Cria uma representação simplificada (útil para log, debug ou JSON)
     */
    public function toArray(): array
    {
        return [
            'name' => $this->name,
            'description' => $this->description,
            'unitAmount' => $this->unitAmount,
            'quantity' => $this->quantity,
            'totalAmount' => $this->getTotalAmount(),
        ];
    }
}
