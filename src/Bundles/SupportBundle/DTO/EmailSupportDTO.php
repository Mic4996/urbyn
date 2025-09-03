<?php

namespace App\Bundles\SupportBundle\DTO;

use Symfony\Component\Validator\Constraints as Assert;

/**
 * DTO para a criação de um novo ticket via formulário de e-mail.
 * A própria classe agora contém as regras de validação.
 */
class EmailSupportDTO
{
    /**
     * @var string|null
     */
    #[Assert\NotBlank(message: 'Por favor, preencha o campo de assunto.')]
    #[Assert\Regex(
        pattern: "/^[a-zA-Z0-9áàâãéêíóôõúçÁÀÂÃÉÊÍÓÔÕÚÇ\\s.,?!:'-]{5,100}$/u", // Esta regex estava correta
        message: 'O assunto contém caracteres inválidos ou o tamanho não é permitido (5 a 100 caracteres).'
    )]
    public ?string $subject = null;

    /**
     * @var string|null
     */
    #[Assert\NotBlank(message: 'Por favor, escreva a sua mensagem.')]
    #[Assert\Regex(
        pattern: "/^[a-zA-Z0-9áàâãéêíóôõúçÁÀÂÃÉÊÍÓÔÕÚÇ\\s.,?!:'\"()_*#\r\n-]{10,1000}$/u",
        message: 'A sua mensagem contém caracteres inválidos ou o tamanho não é permitido (10 a 1000 caracteres).'
    )]
    public ?string $body = null;

    /**
     * @var string|null
     */
    #[Assert\Email(message: 'Por favor, insira um endereço de e-mail válido.')]
    #[Assert\Length(max: 255, maxMessage: 'O e-mail não pode ter mais de {{ limit }} caracteres.')]
    public ?string $email = null;
    
}
