<?php

namespace App\Entity\Abstracts\Traits;

use Doctrine\ORM\Mapping as ORM;

trait OrderCustomerTrait
{
    // Snapshot dos dados do comprador
    #[ORM\Column(type: 'string', length: 180)]
    protected ?string $customerName = null;

    #[ORM\Column(type: 'string', length: 25)]
    protected ?string $customerPhone = null;

    #[ORM\Column(type: 'string', length: 180)]
    protected ?string $customerEmail = null;

    #[ORM\Column(type: 'text', nullable: true)]
    protected ?string $deliveryAddressText = null;

    #[ORM\Column(type: 'text', nullable: true)]
    protected ?string $pickupAddressText = null;

    // Getters e Setters de Cliente...
    public function getCustomerName(): ?string { return $this->customerName; }
    public function setCustomerName(string $name): self { $this->customerName = $name; return $this; }

    public function getCustomerPhone(): ?string { return $this->customerPhone; }
    public function setCustomerPhone(string $phone): self { $this->customerPhone = $phone; return $this; }

    public function getCustomerEmail(): ?string { return $this->customerEmail; }
    public function setCustomerEmail(string $email): self { $this->customerEmail = $email; return $this; }

    public function getDeliveryAddressText(): ?string { return $this->deliveryAddressText; }
    public function setDeliveryAddressText(?string $address): self { $this->deliveryAddressText = $address; return $this; }

    public function getPickupAddressText(): ?string { return $this->pickupAddressText; }
    public function setPickupAddressText(?string $pickupAddressText): static
    {
        $this->pickupAddressText = $pickupAddressText;
        return $this;
    }
}