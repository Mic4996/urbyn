<?php

namespace App\Bundles\Core\Validator\Constraints;

use Symfony\Component\Validator\Constraint;

#[\Attribute(\Attribute::TARGET_PROPERTY | \Attribute::IS_REPEATABLE)]
class MaxQuantityForUnit extends Constraint
{
    public int $max;
    public int $min;
    public string $maxMessage;
    public string $minMessage;
    
    public function __construct(
        int $max, 
        int $min, 
        string $maxMessage = 'A quantidade Máx. não deve ser maior que {{ limit }} un.', 
        string $minMessage = 'A quantidade Máx. não deve ser menor que {{ limit }} un.',
        ?array $groups = null, 
        $payload = null)
    {
        parent::__construct([], $groups, $payload);

        $this->max = $max;
        $this->min = $min;
        $this->maxMessage = $maxMessage;
        $this->minMessage = $minMessage;
    }

    public function getTargets(): string
    {
        return self::PROPERTY_CONSTRAINT;
    }
}
