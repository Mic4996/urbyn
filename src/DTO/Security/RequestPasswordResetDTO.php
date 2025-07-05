<?php
// src/DTO/Security/RequestPasswordResetDTO.php

namespace App\DTO\Security;

use Symfony\Component\Validator\Constraints as Assert;

class RequestPasswordResetDTO
{
    #[Assert\NotBlank(message: 'Por favor, insira seu endereço de e-mail.')]
    #[Assert\Email(message: 'O e-mail "{{ value }}" não é um e-mail válido.')]
    public ?string $email = null;
}