<?php

namespace App\Support\UI;

class Alert
{
    private string $title;
    private string $message;
    private string $bgColor;
    private string $textColor;

    /**
     * @param string $title Título do alerta.
     * @param string $message Mensagem do alerta.
     * @param string $bgColor Classes Tailwind CSS para a cor de fundo (ex: TailwindColors::BG_DANGER).
     * @param string $textColor Classes Tailwind CSS para a cor do texto (ex: TailwindColors::TEXT_WHITE).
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
