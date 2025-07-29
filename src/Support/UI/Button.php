<?php

namespace App\Support\UI;

/**
 * Representa um botão com classes Tailwind CSS.
 */
class Button
{
    /**
     * @param string $label O texto do botão.
     * @param string $url O link para o qual o botão deve redirecionar.
     * @param string $bgColorClasses Classes Tailwind CSS para a cor de fundo e hover (ex: TailwindColors::BTN_PRIMARY_BG).
     * @param string $textColorClasses Classes Tailwind CSS para a cor do texto (ex: TailwindColors::TEXT_WHITE).
     * @param string $extraClasses Classes Tailwind CSS adicionais para o botão (ex: 'shadow-lg').
     */
    public function __construct(
        private string $label,
        private string $url,
        private string $bgColorClasses, // Renomeado de $color para $bgColorClasses
        private string $textColorClasses = TailwindColors::TEXT_WHITE, // Adicionado e com padrão
        private string $extraClasses = '' // Adicionado para flexibilidade
    ) {}

    public function getLabel(): string
    {
        return $this->label;
    }

    public function getUrl(): string
    {
        return $this->url;
    }

    public function getBgColorClasses(): string
    {
        return $this->bgColorClasses;
    }

    public function getTextColorClasses(): string
    {
        return $this->textColorClasses;
    }

    public function getExtraClasses(): string
    {
        return $this->extraClasses;
    }

    /**
     * Retorna todas as classes Tailwind CSS para renderizar o botão.
     */
    public function getAllClasses(): string
    {
        // Classes base para todos os botões (padding, borda, arredondamento, sombra, focus)
        $baseClasses = 'inline-flex items-center px-6 py-3 border border-transparent text-base font-medium rounded-md shadow-sm focus:outline-none focus:ring-2 focus:ring-offset-2 transition-colors duration-200';
        
        return sprintf('%s %s %s %s', $baseClasses, $this->getBgColorClasses(), $this->getTextColorClasses(), $this->getExtraClasses());
    }
}
