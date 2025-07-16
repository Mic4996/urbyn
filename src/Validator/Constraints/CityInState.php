<?php
// src/Validator/Constraints/CityInState.php

namespace App\Validator\Constraints;

use Symfony\Component\Validator\Constraint;

/**
 * Constraint para garantir que a cidade selecionada pertence ao estado selecionado.
 *
 * @Annotation
 * @Target({"CLASS", "ANNOTATION"})
 */
#[\Attribute(\Attribute::TARGET_CLASS | \Attribute::IS_REPEATABLE)]
class CityInState extends Constraint
{
    public string $message = 'A cidade "{{ city }}" não é válida para o estado selecionado.';
    public string $stateProperty = 'state';
    public string $cityProperty = 'city';

    public function getTargets(): string
    {
        // Esta constraint é aplicada à classe inteira, não a uma propriedade individual.
        return self::CLASS_CONSTRAINT;
    }
}