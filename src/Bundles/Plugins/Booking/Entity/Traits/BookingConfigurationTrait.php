<?php

namespace App\Bundles\Plugins\Booking\Entity\Traits;

use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

trait BookingConfigurationTrait
{
    #[ORM\Column(type: Types::INTEGER, options: ["default" => 0])]
    private int $deliveryFeeCents = 0;

    #[ORM\Column(type: Types::INTEGER, options: ["default" => 0])]
    private int $pickupFeeCents = 0;

    #[ORM\Column(type: Types::INTEGER, options: ["default" => 0])]
    private int $minimumOrderValueCents = 0;

    #[ORM\Column(type: Types::INTEGER, options: ["default" => 30])]
    private int $deliveryPreparationTime = 30;

    #[ORM\Column(type: Types::INTEGER, options: ["default" => 60])]
    private int $deliveryTravelTime = 60;

    #[ORM\Column(type: Types::BOOLEAN, options: ["default" => false])]
    private bool $autoReactivateStock = false;

    #[ORM\Column(type: Types::BOOLEAN, options: ["default" => false])]
    private bool $isSchedulingEnabled = false;

    #[ORM\Column(type: Types::INTEGER, options: ["default" => 7])]
    private int $schedulingMaxDays = 7;

    #[ORM\Column(type: Types::BOOLEAN, options: ["default" => false])]
    private bool $isDeliveryEnabled = true;

    #[ORM\Column(type: Types::BOOLEAN, options: ["default" => false])]
    private bool $isPickupEnabled = true;

    #[ORM\Column(type: Types::INTEGER, options: ["default" => 10])]
    private int $maxOrdersPerSlot = 10;

    public function getDeliveryFeeCents(): int { return $this->deliveryFeeCents; }
    public function setDeliveryFeeCents(int $fee): self { $this->deliveryFeeCents = $fee; return $this; }
    
    /**
     * Helper para exibição formatada (apenas para a View)
     */
    public function getDeliveryFeeAsFloat(): float 
    {
        return $this->deliveryFeeCents / 100;
    }


    public function getPickupFeeCents(): int { return $this->pickupFeeCents; }
    public function setPickupFeeCents(int $fee): self { $this->pickupFeeCents = $fee; return $this; }

    /**
     * Helper para exibição formatada (apenas para a View)
     */
    public function getPickupFeeAsFloat(): float 
    {
        return $this->pickupFeeCents / 100;
    }

    public function getMinimumOrderValueCents(): int { return $this->minimumOrderValueCents; }
    public function setMinimumOrderValueCents(int $value): self { $this->minimumOrderValueCents = $value; return $this; }

    public function getMinimumOrderValueAsFloat(): float
    {
        return $this->minimumOrderValueCents / 100;
    }

    public function getDeliveryPreparationTime(): int { return $this->deliveryPreparationTime; }
    public function setDeliveryPreparationTime(int $time): self { $this->deliveryPreparationTime = $time; return $this; }

    public function getDeliveryTravelTime(): int { return $this->deliveryTravelTime; }
    public function setDeliveryTravelTime(int $time): self { $this->deliveryTravelTime = $time; return $this; }

    public function isAutoReactivateStock(): bool { return $this->autoReactivateStock; }
    public function setAutoReactivateStock(bool $autoReactivate): self 
    { 
        $this->autoReactivateStock = $autoReactivate; 
        return $this; 
    }

    public function isSchedulingEnabled(): bool { return $this->isSchedulingEnabled; }
    public function setIsSchedulingEnabled(bool $enabled): self 
    { 
        $this->isSchedulingEnabled = $enabled; 
        return $this; 
    }

    public function getSchedulingMaxDays(): int { return $this->schedulingMaxDays; }
    public function setSchedulingMaxDays(int $days): self 
    { 
        $this->schedulingMaxDays = $days; 
        return $this; 
    }

    public function isDeliveryEnabled(): bool
    {
        return $this->isDeliveryEnabled;
    }

    public function setIsDeliveryEnabled(bool $isDeliveryEnabled): self
    {
        $this->isDeliveryEnabled = $isDeliveryEnabled;
        return $this;
    }

    public function isPickupEnabled(): bool
    {
        return $this->isPickupEnabled;
    }

    public function setIsPickupEnabled(bool $isPickupEnabled): self
    {
        $this->isPickupEnabled = $isPickupEnabled;
        return $this;
    }

    public function getMaxOrdersPerSlot(): int { return $this->maxOrdersPerSlot; }
    public function setMaxOrdersPerSlot(int $max): self { $this->maxOrdersPerSlot = $max; return $this; }
}