<?php

namespace App\Bundles\Core\Entity\Traits\Item;

use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

trait ItemLogisticsTrait {

    #[ORM\Column(type: Types::BOOLEAN, options: ["default" => false])]
    private $isAvailable = false;

    #[ORM\Column(type: Types::BOOLEAN, options: ["default" => false])]
    private $isAvailableForPickup = false;

    #[ORM\Column(type: Types::BOOLEAN, options: ["default" => true])]
    private $isAvailableForDelivery = false;

    public function isAvailable(): bool { return $this->isAvailable; }
    public function setIsAvailable(bool $isAvailable): self { $this->isAvailable = $isAvailable; return $this; }

    public function isAvailableForPickup(): bool { return $this->isAvailableForPickup; }
    public function setIsAvailableForPickup(bool $isAvailableForPickup): self { $this->isAvailableForPickup = $isAvailableForPickup; return $this; }

    public function isAvailableForDelivery(): bool { return $this->isAvailableForDelivery; }
    public function setIsAvailableForDelivery(bool $isAvailableForDelivery): self { $this->isAvailableForDelivery = $isAvailableForDelivery; return $this; }
}