<?php

namespace App\Bundles\Plugins\Booking\Dto;

use App\Bundles\Core\Dto\Order\OrderCheckoutDto;
use App\Bundles\Core\Entity\Workspace\Address;
use App\Bundles\Core\Enum\Order\ScheduleType;
use App\Entity\UserAddress;
use Symfony\Component\Validator\Constraints as Assert;

class BookingOrderCheckoutDto extends OrderCheckoutDto
{
    /**
     * O local de retirada (unidade do estabelecimento)
     */
    #[Assert\Expression(
        expression: "this.getDeliveryType()?.value == 'pickup' ? value != null : true",
        message: "Por favor, selecione o local onde deseja retirar seu pedido.",
    )]
    private ?Address $pickupLocation = null;

    /**
     * O endereço de entrega (residência do cliente)
     */
    #[Assert\Expression(
        expression: "this.getDeliveryType()?.value == 'delivery' ? value != null : true",
        message: "Por favor, selecione para qual endereço devemos entregar.",
    )]
    private ?UserAddress $userDeliveryAddress = null;

    /**
     * Tipo de agendamento (immediate ou scheduled)
     */
    #[Assert\NotBlank(message: "Selecione quando deseja receber seu pedido.")] 
    private ?ScheduleType $schedule = ScheduleType::IMMEDIATE;

    /**
     * Dia selecionado (Y-m-d)
     */
    #[Assert\Expression(
        expression: "this.getSchedule()?.value == 'scheduled' ? value != null : true",
        message: "Por favor, selecione o dia para o agendamento.",
    )]
    private ?string $scheduled_day = null;

    /**
     * Hora selecionada (String vinda do JS)
     */
    #[Assert\Expression(
        expression: "this.getSchedule()?.value == 'scheduled' ? value != null : true",
        message: "Por favor, selecione o horário para o agendamento.",
    )]
    private ?string $scheduled_hour = null;

    public function getPickupLocation(): ?Address { return $this->pickupLocation; }
    public function setPickupLocation(?Address $pickupLocation): self { $this->pickupLocation = $pickupLocation; return $this; }

    public function getUserDeliveryAddress(): ?UserAddress { return $this->userDeliveryAddress; }
    public function setUserDeliveryAddress(?UserAddress $userDeliveryAddress): self { $this->userDeliveryAddress = $userDeliveryAddress; return $this; }

    public function getSchedule(): ?ScheduleType { return $this->schedule; }
    public function setSchedule(?ScheduleType $schedule): self { $this->schedule = $schedule; return $this; }

    public function getScheduledDay(): ?string { return $this->scheduled_day; }
    public function setScheduledDay(?string $scheduled_day): self { $this->scheduled_day = $scheduled_day; return $this; }

    public function getScheduledHour(): ?string { return $this->scheduled_hour; }
    public function setScheduledHour(?string $scheduled_hour): self { $this->scheduled_hour = $scheduled_hour; return $this; }
}