<?php

namespace App\Support\UI;

class Button
{
    /**
     * @param string $label O texto do botão.
     * @param string $url O link para o qual o botão deve redirecionar.
     * @param string $color A cor do botão, como 'btn-primary', 'btn-secondary', etc.
     */
    public function __construct(
        private string $label,
        private string $url,
        private string $color,
    ) {}

    public function getLabel(): string
    {
        return $this->label;
    }

    public function getUrl(): string
    {
        return $this->url;
    }

    public function getColor(): string
    {
        return $this->color;
    }

    public function toArray(): array
    {
        return [
            'label' => $this->label,
            'url' => $this->url,
            'color' => $this->color,
        ];
    }

}
