<?php

namespace App\Bundles\PluginsBundle\Validator\Constraints;

use Symfony\Component\Validator\Constraint;

#[\Attribute(\Attribute::TARGET_PROPERTY | \Attribute::IS_REPEATABLE)]
class QuantityAvailable extends Constraint
{
    // Limites e mensagens para quilos
    public float $minKg = 0.1;
    public float $maxKg = 10000.0;
    public string $minKgMessage = 'A quantidade disponível deve ser maior ou igual a {{ minKg }} kg.';
    public string $maxKgMessage = 'A quantidade disponível não deve ser maior que {{ maxKg }} kg.';
    
    // Limites e mensagens para unidades
    public float $minUnit = 1;
    public float $maxUnit = 10000;
    public string $minUnitMessage = 'A quantidade disponível deve ser maior ou igual a {{ minUnit }} un.';
    public string $maxUnitMessage = 'A quantidade disponível não deve ser maior que {{ maxUnit }} un.';

    public function __construct(
        ?float $minKg = null,
        ?float $maxKg = null,
        ?string $minKgMessage = null,
        ?string $maxKgMessage = null,
        ?float $minUnit = null,
        ?float $maxUnit = null,
        ?string $minUnitMessage = null,
        ?string $maxUnitMessage = null,
        ?array $groups = null,
        $payload = null
    ) {
        parent::__construct([], $groups, $payload);

        $this->minKg = $minKg ?? $this->minKg;
        $this->maxKg = $maxKg ?? $this->maxKg;
        $this->minKgMessage = $minKgMessage ?? $this->minKgMessage;
        $this->maxKgMessage = $maxKgMessage ?? $this->maxKgMessage;
        $this->minUnit = $minUnit ?? $this->minUnit;
        $this->maxUnit = $maxUnit ?? $this->maxUnit;
        $this->minUnitMessage = $minUnitMessage ?? $this->minUnitMessage;
        $this->maxUnitMessage = $maxUnitMessage ?? $this->maxUnitMessage;
    }
    
    public function getTargets(): string
    {
        return self::PROPERTY_CONSTRAINT;
    }
}
