<?php

namespace App\Bundles\PluginsBundle\Validator\Constraints;

use Symfony\Component\Validator\Constraint;

#[\Attribute(\Attribute::TARGET_PROPERTY | \Attribute::IS_REPEATABLE)]
class MaxQuantityForKilogram extends Constraint
{
    public float $max;
    public string $maxMessage;
    
    public function __construct(
        float $max, 
        string $maxMessage = 'A quantidade max. reservável não deve ser maior que {{ max }}.', 
        ?array $groups = null, 
        $payload = null)
    {
        // passa como opção para o parent (o parent popula as propriedades públicas do objeto)
        parent::__construct([
            'max' => $max, 
            'maxMessage' => $maxMessage
        ], $groups, $payload);

        // garante que a propriedade também existe localmente
        $this->max = $max;
        $this->maxMessage = $maxMessage;
    }

    public function getTargets(): string
    {
        return self::PROPERTY_CONSTRAINT;
    }
}
