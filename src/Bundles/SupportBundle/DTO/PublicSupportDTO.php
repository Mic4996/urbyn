<?php

namespace App\Bundles\SupportBundle\DTO;

use Symfony\Component\Validator\Constraints as Assert;

class PublicSupportDTO
{
    #[Assert\NotBlank(message: 'Por favor, introduza o seu endereço de e-mail.')]
    #[Assert\Email(message: "O e-mail '{{ value }}' não é um endereço válido.")]
    public ?string $email = null;

    #[Assert\NotBlank(message: 'Por favor, preencha o campo de assunto.')]
    #[Assert\Regex(
        pattern: "/^[a-zA-Z0-9áàâãéêíóôõúçÁÀÂÃÉÊÍÓÔÕÚÇ\\s.,?!:'-]{5,100}$/u",
        message: 'O assunto contém caracteres inválidos ou o tamanho não é permitido.'
    )]
    public ?string $subject = null;

    #[Assert\NotBlank(message: 'Por favor, escreva a sua mensagem.')]
    #[Assert\Regex(
        pattern: "/^[a-zA-Z0-9áàâãéêíóôõúçÁÀÂÃÉÊÍÓÔÕÚÇ\\s.,?!:'\"()_*#\r\n-]{10,1500}$/u",
        message: 'A sua mensagem contém caracteres inválidos ou o tamanho não é permitido (10 a 1500 caracteres).'
    )]
    public ?string $body = null;
}