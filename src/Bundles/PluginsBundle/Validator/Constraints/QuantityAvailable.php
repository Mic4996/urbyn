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

    public function getTargets(): string
    {
        return self::PROPERTY_CONSTRAINT;
    }
}
