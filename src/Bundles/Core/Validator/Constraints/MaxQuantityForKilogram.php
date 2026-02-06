<?php

namespace App\Bundles\Core\Validator\Constraints;

use Symfony\Component\Validator\Constraint;

#[\Attribute(\Attribute::TARGET_PROPERTY | \Attribute::IS_REPEATABLE)]
class MaxQuantityForKilogram extends Constraint
{
    public int $max;
    public int $min;
    public string $maxMessage;
    public string $minMessage;

    public function __construct(
        int $max,
        int $min,
        string $maxMessage = 'A quantidade Máx. não deve ser maior que {{ limit }}',
        string $minMessage = 'A quantidade Máx. não deve ser menor que {{ limit }}',
        ?array $groups = null,
        mixed $payload = null
    ) {
        parent::__construct([], $groups, $payload);

        $this->max = $max;
        $this->min = $min;
        
        $maxSuffix = ($max >= 1000) ? ' kg' : ' g';
        $this->maxMessage = $maxMessage . $maxSuffix;
        $minSuffix = ($min >= 1000) ? ' kg' : ' g';
        $this->minMessage = $minMessage . $minSuffix;
    }

    public function getTargets(): string
    {
        return self::PROPERTY_CONSTRAINT;
    }
}
