<?php
// src/Validator/Constraints/CityInStateValidator.php

namespace App\Validator\Constraints;

use App\Service\GeographicService;
use Symfony\Component\Validator\Constraint;
use Symfony\Component\Validator\ConstraintValidator;
use Symfony\Component\Validator\Exception\UnexpectedTypeException;

class CityInStateValidator extends ConstraintValidator
{
    public function __construct(private GeographicService $geographicService)
    {
    }

    public function validate(mixed $value, Constraint $constraint): void
    {
        if (!$constraint instanceof CityInState) {
            throw new UnexpectedTypeException($constraint, CityInState::class);
        }

        // Pega os valores do estado e da cidade do objeto (nosso DTO)
        $stateAcronym = $value->{$constraint->stateProperty};
        $cityName = $value->{$constraint->cityProperty};

        // Se o estado ou a cidade não foram preenchidos, outras constraints (NotBlank) cuidarão disso.
        if (null === $stateAcronym || '' === $stateAcronym || null === $cityName || '' === $cityName) {
            return;
        }

        // Usa o serviço para obter a lista de cidades válidas para o estado selecionado
        $validCities = $this->geographicService->getChoiceCitiesByState($stateAcronym);

        // Verifica se a cidade enviada está na lista de cidades válidas
        if (!isset($validCities[$cityName])) {
            // Se não estiver, adiciona uma violação de validação ao campo 'city'
            $this->context->buildViolation($constraint->message)
                ->setParameter('{{ city }}', $this->formatValue($cityName))
                ->atPath($constraint->cityProperty)
                ->addViolation();
        }
    }
}