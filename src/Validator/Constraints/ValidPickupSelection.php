<?php

namespace App\Validator\Constraints;

use Symfony\Component\Validator\Constraint;

/**
 * @Annotation
 */
class ValidPickupSelection extends Constraint
{
    public string $missingAddressMessage = 'Você deve selecionar um endereço de retirada ao escolher retirada no local.';
    public string $invalidAddressMessage = 'O endereço de retirada selecionado não é válido.';

    public function getTargets(): string
    {
        // A constraint atua sobre o objeto (não sobre um campo específico)
        return self::CLASS_CONSTRAINT;
    }
}
