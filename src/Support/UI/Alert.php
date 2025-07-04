<?php

namespace App\Support\UI;

class Alert
{
    private string $title;
    private string $message;
    private string $bgColor;
    private string $textColor;

    /**
     * @var string $title Título do alerta.
     * @var string $message Mensagem do alerta.
     * @var string $bgColor Cor de fundo do alerta.
     * @var string $textColor Cor do texto do alerta.
     */
    public function __construct(string $title, string $message, string $bgColor, string $textColor)
    {
        $this->title = $title;
        $this->message = $message;
        $this->bgColor = $bgColor;
        $this->textColor = $textColor;
    }

    public function getTitle(): string
    {
        return $this->title;
    }

    public function getMessage(): string
    {
        return $this->message;
    }

    public function getBgColor(): string
    {
        return $this->bgColor;
    }

    public function getTextColor(): string
    {
        return $this->textColor;
    }

    public function toArray(): array
    {
        return [
            'title' => $this->getTitle(),
            'message' => $this->getMessage(),
            'bg' => $this->getBgColor(),
            'text' => $this->getTextColor(),
        ];
    }

}