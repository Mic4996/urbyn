<?php

namespace App\Model;

class ViewportDefinition
{
    public function __construct(
        public int $width,
        public int $height,
        public string $label,
        public string $proportionName,
        public bool $isDefault = false,
        public string $svg = ''
    ) {}

    public function toArray(): array
    {
        return [
            'width' => $this->width,
            'height' => $this->height,
            'label' => $this->label,
            'proportion_name' => $this->proportionName,
            'default' => $this->isDefault,
            'svg' => $this->svg,
        ];
    }

    public function toJSON(): string
    {
        return json_encode($this->toArray());
    }
}
