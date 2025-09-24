<?php

namespace App\Bundles\PluginsBundle\Validator\Constraints;

use Symfony\Component\Validator\Constraint;

#[\Attribute(\Attribute::TARGET_PROPERTY | \Attribute::IS_REPEATABLE)]
class MinQuantityForKilogram extends Constraint
{
    public ?float $min = null;
    public ?string $minMessage = null;
    public ?string $maxMessage = null;
    
    public function __construct(
        ?float $min = null,
        ?string $minMessage = 'A quantidade min. reservavel deve ser maior ou igual a {{ min }}.',
        ?string $maxMessage = 'A quantidade min. reservavel não deve ser maior que {{ max }}.',
        ?array $groups = null, $payload = null)
    {
        // passa como opção para o parent (o parent popula as propriedades públicas do objeto)
        parent::__construct([
            'min' => $min,
            'minMessage' => $minMessage, 
            'maxMessage' => $maxMessage
        ], $groups, $payload);

        // garante que a propriedade também existe localmente
        $this->min = $min;
        $this->minMessage = $minMessage;
        $this->maxMessage = $maxMessage;
    }

    public function getTargets(): string
    {
        return self::PROPERTY_CONSTRAINT;
    }
}
