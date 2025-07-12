<?php
// src/DTO/User/UserProfileDTO.php

namespace App\DTO\User;

use App\Entity\User;
use Symfony\Component\Validator\Constraints as Assert;

class UserProfileDTO
{
    #[Assert\NotBlank(message: 'O nome é obrigatório.')]
    #[Assert\Length(min: 2, max: 32)]
    #[Assert\Regex(pattern: "/^[a-zA-ZÀ-ú\s'-]{2,32}$/u", message: 'O nome contém caracteres inválidos.')]
    public ?string $firstName = null;

    #[Assert\NotBlank(message: 'O sobrenome é obrigatório.')]
    #[Assert\Length(min: 2, max: 40)]
    #[Assert\Regex(pattern: "/^[a-zA-ZÀ-ú\s'-]{2,40}$/u", message: 'O sobrenome contém caracteres inválidos.')]
    public ?string $lastName = null;

    #[Assert\NotBlank(message: 'O e-mail é obrigatório.')]
    #[Assert\Email(message: 'O endereço de e-mail não é válido.')]
    public ?string $email = null;

    #[Assert\NotBlank(message: 'O número de telefone é obrigatório.')]
    public ?string $phone = null;

    public bool $isEmailConfirmed = false;
    public bool $isPendingEmailChange = false;

    /**
     * Método de fábrica para criar e popular o DTO a partir da entidade User.
     */
    public static function createFromUser(User $user): self
    {
        $dto = new self();
        $dto->firstName = $user->getFirstName();
        $dto->lastName = $user->getLastName();
        $dto->email = $user->getEmail();
        $dto->phone = $user->getPhone();

        $dto->isEmailConfirmed = $user->isEmailConfirmed();
        $dto->isPendingEmailChange = $user->getPendingEmailChange() !== null;

        return $dto;
    }
}