<?php

namespace App\Bundles\Core\Entity\Contract;

interface SizeableInterface
{
    public function getName(): ?string;
    public function setName(?string $name): self;

    public function getAbbreviation(): string;
    public function setAbbreviation(string $abbreviation): self;

    public function getPriceModifierCents(): int;
    public function setPriceModifierCents(int $priceModifierCents): self;
}