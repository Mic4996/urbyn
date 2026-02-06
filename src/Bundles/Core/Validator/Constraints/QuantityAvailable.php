<?php

namespace App\Bundles\Core\Validator\Constraints;

use Symfony\Component\Validator\Constraint;

#[\Attribute(\Attribute::TARGET_PROPERTY | \Attribute::IS_REPEATABLE)]
class QuantityAvailable extends Constraint
{
    public int $minGrams = 100; // 0.1 kg
    public int $maxGrams = 10000000; // 10.000 kg
    public int $minUnit = 1;
    public int $maxUnit = 10000;

    public string $minKgMessage = 'A quantidade disponível deve ser maior ou igual a {{ limit }}';
    public string $maxKgMessage = 'A quantidade disponível não deve ser maior que {{ limit }}';
    public string $minUnitMessage = 'A quantidade disponível deve ser maior ou igual a {{ limit }} un.';
    public string $maxUnitMessage = 'A quantidade disponível não deve ser maior que {{ limit }} un.';

    public function __construct(
        ?int $minGrams = null,
        ?int $maxGrams = null,
        ?int $minUnit = null,
        ?int $maxUnit = null,
        ?string $minKgMessage = null,
        ?string $maxKgMessage = null,
        ?string $minUnitMessage = null,
        ?string $maxUnitMessage = null,
        ?array $groups = null,
        $payload = null
    ) {
        parent::__construct([], $groups, $payload);

        $this->minGrams = $minGrams;
        $this->maxGrams = $maxGrams;
        
        $this->minUnit = $minUnit ?? $this->minUnit;
        $this->maxUnit = $maxUnit ?? $this->maxUnit;

        $sufixMinKg = ($minGrams >= 1000) ? ' kg' : ' g';
        $sufixMaxKg = ($maxGrams >= 1000) ? ' kg' : ' g';
        $this->minKgMessage = ($minKgMessage ?? $this->minKgMessage) . $sufixMinKg;
        $this->maxKgMessage = ($maxKgMessage ?? $this->maxKgMessage) . $sufixMaxKg;

        $this->minUnitMessage = $minUnitMessage ?? $this->minUnitMessage;
        $this->maxUnitMessage = $maxUnitMessage ?? $this->maxUnitMessage;
    }

    public function getTargets(): string
    {
        return self::PROPERTY_CONSTRAINT;
    }
} 
