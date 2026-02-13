<?php

namespace App\Bundles\Core\Dto\Order;

use App\Bundles\Core\Enum\Payment\PaymentFlow;
use App\Bundles\Core\Enum\Order\DeliveryType;
use App\Bundles\Core\Enum\Payment\PaymentMethod;
use Symfony\Component\Validator\Constraints as Assert;

class OrderCheckoutDto
{
    #[Assert\NotNull(message: "Por favor, selecione como deseja receber seu pedido.")]
    protected ?DeliveryType $deliveryType = null;

    #[Assert\NotNull(message: "Selecione uma forma de pagamento.")]
    protected ?PaymentFlow $paymentFlow = null;

    /**
     * Método de pagamento online (via Gateway)
     */
    #[Assert\Expression(
        expression: "this.getPaymentFlow()?.value == 'online' ? value != null : true",
        message: "Selecione o método de pagamento online."
    )]
    protected ?PaymentMethod $onlineMethod = null;

    /**
     * Método de pagamento local (Presencial)
     */
    #[Assert\Expression(
        expression: "this.getPaymentFlow()?.value == 'on_delivery' ? value != null : true",
        message: "Selecione como pagará na entrega."
    )]
    protected ?PaymentMethod $localMethod = null;

    #[Assert\Length(max: 500, maxMessage: "As observações não podem exceder {{ limit }} caracteres.")]
    protected ?string $notes = null;

    // --- Getters e Setters ---

    public function getDeliveryType(): ?DeliveryType { return $this->deliveryType; }
    public function setDeliveryType(?DeliveryType $deliveryType): self { $this->deliveryType = $deliveryType; return $this; }

    public function getPaymentFlow(): ?PaymentFlow { return $this->paymentFlow; }
    public function setPaymentFlow(?PaymentFlow $paymentFlow): self { $this->paymentFlow = $paymentFlow; return $this; }

    public function getOnlineMethod(): ?PaymentMethod 
    { 
        return $this->onlineMethod; 
    }

    public function setOnlineMethod(?PaymentMethod $onlineMethod): self 
    { 
        $this->onlineMethod = $onlineMethod; 
        return $this; 
    }

    public function getLocalMethod(): ?PaymentMethod 
    { 
        return $this->localMethod; 
    }

    public function setLocalMethod(?PaymentMethod $localMethod): self 
    { 
        $this->localMethod = $localMethod; 
        return $this; 
    }

    public function getNotes(): ?string { return $this->notes; }
    public function setNotes(?string $notes): self { $this->notes = $notes; return $this; }
}