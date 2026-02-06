<?php

namespace App\Bundles\Core\Entity\Contract;

interface ColorableInterface
{
    public function getName(): ?string;
    public function setName(string $name): self;

    public function getHex(): ?string;
    public function setHex(?string $hex): self;

    public function getPriceModifierCents(): int;
    public function setPriceModifierCents(int $priceModifierCents): self;
}