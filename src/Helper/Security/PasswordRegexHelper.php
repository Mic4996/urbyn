<?php

namespace App\Helper\Security;

use Symfony\Component\DependencyInjection\ParameterBag\ParameterBagInterface;
use Symfony\Component\Validator\Constraints\Regex;

class PasswordRegexHelper
{
    private string $pattern;
    private string $message;

    public function __construct(ParameterBagInterface $parameterBag)
    {
        $this->pattern = $parameterBag->get('security.password_pattern');
        $this->message = $parameterBag->get('security.password_pattern_info');
    }

    /**
     * Retorna o padrão formatado corretamente com delimitadores e o modificador 'u'.
     */
    public function getFormattedPattern(): string
    {
        // Verifica se o padrão já tem delimitadores (barra /)
        if (preg_match('/^\/.*\/[a-z]*$/i', $this->pattern)) {
            // Já possui delimitadores, apenas garante que termina com 'u'
            return rtrim($this->pattern, 'u') . 'u';
        }

        // Adiciona delimitadores e o modificador 'u'
        return '/' . $this->pattern . '/u';
    }

    /**
     * Retorna o padrão de regex para ser usado diretamente em validações javascript ou pattern HTML.
     */
    public function getPatternForHtml(): string
    {
        // Formata o padrão para uso em HTML, removendo os delimitadores
        return str_replace(['/', 'u'], '', $this->getFormattedPattern());
    }

    /**
     * Retorna uma constraint pronta para ser usada no Form ou na validação manual.
     */
    public function getRegexConstraint(): Regex
    {
        return new Regex([
            'pattern' => $this->getFormattedPattern(),
            'message' => $this->message,
        ]);
    }

    /**
     * Para casos em que você queira apenas a mensagem.
     */
    public function getMessage(): string
    {
        return $this->message;
    }
    
    /**
     * Retorna uma lista de requisitos para a senha.
     * 
     * @return array Lista de requisitos com descrições.
     */
    public function getRequirementList(): array
    {
        return [
            'length' => 'Entre 8 e 12 caracteres',
            'uppercase' => 'Pelo menos 1 letra maiúscula',
            'lowercase' => 'Pelo menos 1 letra minúscula',
            'digit' => 'Pelo menos 1 número',
            'special' => 'Pelo menos 1 caractere especial (!@#$%^&*)',
        ];
    }

}
