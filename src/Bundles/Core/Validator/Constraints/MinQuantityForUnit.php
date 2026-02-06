<?php

namespace App\Bundles\Core\Validator\Constraints;

use Symfony\Component\Validator\Constraint;

#[\Attribute(\Attribute::TARGET_PROPERTY | \Attribute::IS_REPEATABLE)]
class MinQuantityForUnit extends Constraint
{
    // Usamos int para representar unidades inteiras
    public int $min;
    public int $max;
    public string $minMessage;
    public string $maxMessage;

    public function __construct(
        int $min,
        int $max,
        ?string $minMessage = 'A quantidade Min. deve ser maior ou igual a {{ limit }} un',
        ?string $maxMessage = 'A quantidade Min. não deve ser maior que {{ limit }} un',
        ?array $groups = null,
        mixed $payload = null
    ) {
        parent::__construct([], $groups, $payload);

        $this->min = $min;
        $this->max = $max;

        $this->minMessage = $minMessage;
        $this->maxMessage = $maxMessage;
    }

    public function getTargets(): string
    {
        return self::PROPERTY_CONSTRAINT;
    }
}