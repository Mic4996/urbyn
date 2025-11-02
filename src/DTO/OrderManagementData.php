<?php

namespace App\DTO;

use App\Entity\Abstracts\AbstractOrder;
use App\Enum\DeliveryType;
use App\Enum\OrderStatus;
use App\Enum\PaymentMethod;
use Symfony\Component\Validator\Constraints as Assert;

class OrderManagementData
{
    public ?OrderStatus $status = null;
    #[Assert\NotNull(message: 'O método de pagamento é obrigatório.')]
    public ?PaymentMethod $paymentMethod = null;
    #[Assert\NotNull(message: 'O tipo de entrega é obrigatório.')]
    public ?DeliveryType $deliveryType = null;
    #[Assert\Type(\DateTimeInterface::class, message: 'A data agendada deve ser uma data válida.')]
    #[Assert\GreaterThanOrEqual('today', message: 'A data agendada não pode ser no passado.')]
    public ?\DateTimeInterface $scheduledAt = null;

    public ?string $pickupAddressText = null; // Endereço de retirada formatado
    public ?string $deliveryAddressText = null; // Endereço de entrega formatado

    // Methodo para criar OrderManagementData a partir de um AbstractOrder
    public static function fromOrder(AbstractOrder $order): self
    {
        $data = new self();
        $data->status = $order->getStatus();
        $data->paymentMethod = $order->getPaymentMethod();
        $data->deliveryType = $order->getDeliveryType();
        $data->pickupAddressText = $order->getPickupAddressText();
        $data->deliveryAddressText = $order->getDeliveryAddressText();
        $data->scheduledAt = $order->getScheduledAt();
        return $data;
    }
}
