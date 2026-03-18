<?php

namespace App\Bundles\Core\Dto\Order;

use App\Bundles\Core\Entity\Workspace\Address;
use App\Bundles\Core\Enum\Payment\PaymentFlow;
use App\Bundles\Core\Enum\Order\DeliveryType;
use App\Bundles\Core\Enum\Order\ScheduleType;
use App\Bundles\Core\Enum\Payment\PaymentMethod;
use App\Entity\UserAddress;
use Symfony\Component\Validator\Constraints as Assert;

class OrderCheckoutDto
{
    #[Assert\NotNull(message: "Por favor, selecione como deseja receber seu pedido.")]
    protected ?DeliveryType $deliveryType = null;

    #[Assert\NotNull(message: "Selecione uma forma de pagamento.")]
    protected ?PaymentFlow $paymentFlow = null;

    #[Assert\NotNull(message: "Selecione uma forma de pagamento.")]
    protected ?PaymentMethod $paymentMethod = null;

    #[Assert\Expression(
        expression: "this.getDeliveryType()?.value == 'pickup' ? value != null : true",
        message: "Por favor, selecione o local onde deseja retirar seu pedido.",
    )]
    protected ?Address $pickupLocation = null;

    #[Assert\Expression(
        expression: "this.getDeliveryType()?.value == 'delivery' ? value != null : true",
        message: "Por favor, selecione para qual endereço devemos entregar.",
    )]
    protected ?UserAddress $userDeliveryAddress = null;

    #[Assert\NotBlank(message: "Selecione quando deseja receber seu pedido.")] 
    protected ?ScheduleType $schedule = null;

    #[Assert\Expression(
        expression: "this.getSchedule()?.value == 'scheduled' ? value != null : true",
        message: "Por favor, selecione o dia para o agendamento.",
    )]
    protected ?string $scheduledDay = null;

    #[Assert\Expression(
        expression: "this.getSchedule()?.value == 'scheduled' ? value != null : true",
        message: "Por favor, selecione o horário para o agendamento.",
    )]
    protected ?string $scheduledHour = null;

    #[Assert\Length(max: 500, maxMessage: "As observações não podem exceder {{ limit }} caracteres.")]
    protected ?string $notes = null;

    // --- Getters e Setters ---

    public function getDeliveryType(): ?DeliveryType { return $this->deliveryType; }
    public function setDeliveryType(?DeliveryType $deliveryType): self { $this->deliveryType = $deliveryType; return $this; }

    public function getPaymentFlow(): ?PaymentFlow { return $this->paymentFlow; }
    /* public function setPaymentFlow(?PaymentFlow $paymentFlow): self { $this->paymentFlow = $paymentFlow; return $this; } */

    public function getPaymentMethod(): ?PaymentMethod { return $this->paymentMethod; }
    /* public function setPaymentMethod(?PaymentMethod $paymentMethod): self { $this->paymentMethod = $paymentMethod; return $this; } */
    public function setPaymentMethod(?PaymentMethod $paymentMethod): self 
    { 
        $this->paymentMethod = $paymentMethod; 
        if ($paymentMethod) {
            $this->paymentFlow = $paymentMethod->isOnline() ? PaymentFlow::ONLINE : PaymentFlow::ON_DELIVERY;
        }
        
        return $this; 
    }

    public function getPickupLocation(): ?Address { return $this->pickupLocation; }
    public function setPickupLocation(?Address $pickupLocation): self { $this->pickupLocation = $pickupLocation; return $this; }

    public function getUserDeliveryAddress(): ?UserAddress { return $this->userDeliveryAddress; }
    public function setUserDeliveryAddress(?UserAddress $userDeliveryAddress): self { $this->userDeliveryAddress = $userDeliveryAddress; return $this; }

    public function getSchedule(): ?ScheduleType { return $this->schedule; }
    public function setSchedule(?ScheduleType $schedule): self { $this->schedule = $schedule; return $this; }

    public function getScheduledDay(): ?string { return $this->scheduledDay; }
    public function setScheduledDay(?string $scheduledDay): self { $this->scheduledDay = $scheduledDay; return $this; }

    public function getScheduledHour(): ?string { return $this->scheduledHour; }
    public function setScheduledHour(?string $scheduledHour): self { $this->scheduledHour = $scheduledHour; return $this; }
    
    public function getNotes(): ?string { return $this->notes; }
    public function setNotes(?string $notes): self { $this->notes = $notes; return $this; }
}