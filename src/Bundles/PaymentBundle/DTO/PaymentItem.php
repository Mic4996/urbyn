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
    
    public function getTotalAmount(): int
    {
        // Como já passamos o valor calculado para o unitAmount
        // em itens complexos, o total segue sendo a multiplicação.
        return $this->unitAmount * $this->quantity;
    }
}
