<?php

namespace App\Support\UI;

class Badge
{
    private string $bgColor;
    private string $textColor;
    private string $label;

    /**
     * @param string $bgColor Classes Tailwind CSS de fundo do badge (ex: TailwindColors::BG_DANGER).
     * @param string $textColor Classes Tailwind CSS do texto do badge (ex: TailwindColors::TEXT_WHITE).
     * @param string $label Texto do badge.
     */
    public function __construct(string $bgColor, string $textColor, string $label)
    {
        $this->bgColor = $bgColor;
        $this->textColor = $textColor;
        $this->label = $label;
    }

    public function getBgClass(): string
    {
        return $this->bgColor;
    }

    public function getTextClass(): string
    {
        return $this->textColor;
    }

    public function getLabel(): string
    {
        return $this->label;
    }
}
