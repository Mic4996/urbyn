<?php

namespace App\Bundles\PluginsBundle\File\Booking\Item;

use App\Bundles\PluginsBundle\Plugin\BookingPlugin;
use App\Model\ViewportDefinition;

class ImageConfiguration
{
    private readonly array $imageConfig;

    public function __construct(private readonly BookingPlugin $plugin){
        $this->imageConfig = $plugin->getDataConfig(BookingPlugin::DATA_TYPE_IMAGE);
    }

    public function getFormats(): string
    {
        return $this->imageConfig['formats'];
    }

    public function getFormatsText(): string
    {
        return $this->imageConfig['formats_text'];
    }
    
    public function getMaxSize(): int
    {
        return $this->imageConfig['max_size'];
    }

    public function getMaxSizeText(): string
    {
        return $this->imageConfig['max_size_text'];
    }

    public function getDefaultPath(): string
    {
        return $this->imageConfig['default_path'];
    }

    public function getSquare(): array
    {
        return $this->imageConfig['square'] ?? [];
    }

    public function getRectangle(): array
    {
        return $this->imageConfig['rectangle'] ?? [];
    }

    /**
     * Retorna a lista de Viewports para o formulário.
     */
    public function getViewports(string $currentProportionName): array
    {
        $viewports = [];
        foreach (['square', 'rectangle'] as $type) {
            if (!isset($this->imageConfig[$type])) {
                continue;
            }
            $config = $this->imageConfig[$type];
            $viewports[] = (new ViewportDefinition(
                width: $config['width'],
                height: $config['height'],
                label: $config['label'],
                proportionName: $config['proportion_name'],
                svg: $this->getProportionSvg($config['proportion_name']),
                isDefault: $currentProportionName === $config['proportion_name']
            ))->toArray();
        }
        return $viewports;
    }

    /**
     * Retorna o Viewport padrão como JSON.
     */
    public function getViewPortDefault(string $currentProportionName): string
    {
        foreach (['square', 'rectangle'] as $type) {
            if (!isset($this->imageConfig[$type])) {
                continue;
            }
            $config = $this->imageConfig[$type];
            if ($currentProportionName === $config['proportion_name']) {
                $viewport = new ViewportDefinition(
                    width: $config['width'],
                    height: $config['height'],
                    label: $config['label'],
                    proportionName: $config['proportion_name'],
                    svg: $this->getProportionSvg($config['proportion_name']),
                    isDefault: true
                );
                return $viewport->toJSON();
            }
        }
        return '{}'; // Retorno seguro
    }

    private function getProportionSvg(string $proportionName): string
    {
        return match($proportionName) {
            'square' => '<svg class="h-5 w-5 text-gray-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><rect x="4" y="4" width="16" height="16" rx="2" ry="2" /></svg>',
            'rectangle' => '<svg class="h-5 w-5 text-gray-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><rect x="3" y="9" width="18" height="6" rx="1" ry="1" /></svg>',
            default => '',
        };
    }

}