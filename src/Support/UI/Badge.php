<?php

namespace App\Support\UI;

class Badge
{

    private string $bgColor;
    private string $textColor;
    private string $label;
    /**
     * @param string $bgColor Class color Bootstrap de fundo do badge.
     * @param string $textColor Class color Bootstrap do texto do badge.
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