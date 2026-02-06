<?php

namespace App\Bundles\Core\Validator\Constraints;

use Symfony\Component\Validator\Constraint;

#[\Attribute(\Attribute::TARGET_PROPERTY | \Attribute::IS_REPEATABLE)]
class MinQuantityForKilogram extends Constraint
{
    public int $minGrams;
    public int $maxGrams;
    public string $minMessage;
    public string $maxMessage;

    public function __construct(
        int $min,
        int $max,
        ?string $minMessage = 'A quantidade Min. deve ser maior ou igual a {{ limit }}',
        ?string $maxMessage = 'A quantidade Min. não deve ser maior que {{ limit }}',
        ?array $groups = null,
        mixed $payload = null
    ) {
        parent::__construct([], $groups, $payload);

        $suffix = ($min >= 1000) ? ' kg' : ' g';
        $this->minGrams = $min !== null ? (int)$min : $this->minGrams;

        $maxSufix = ($max >= 1000) ? ' kg' : ' g';  
        $this->maxGrams = $max !== null ? (int)$max : $this->maxGrams;

        $this->minMessage = $minMessage . $suffix;
        $this->maxMessage = $maxMessage . $maxSufix;
    }

    public function getTargets(): string
    {
        return self::PROPERTY_CONSTRAINT;
    }
}