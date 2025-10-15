<?php

namespace App\Contracts;

interface CustomerDataInterface
{
    public function getCustomerName(): ?string;
    public function setCustomerName(string $name): self;

    public function getCustomerEmail(): ?string;
    public function setCustomerEmail(string $email): self;

    public function getCustomerPhone(): ?string;
    public function setCustomerPhone(string $phone): self;
}
