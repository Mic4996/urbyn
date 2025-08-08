<?php

namespace App\Bundles\Workspace\AppBusinessBundle\Service;

use App\Model\ViewportDefinition;

class LogoConfiguration
{
    private array $logoConfig;

    public function __construct(array $logoConfig)
    {
        $this->logoConfig = $logoConfig;
    }

    public function getFormats(): string
    {
        return $this->logoConfig['formats'];
    }

    public function getFormatsText(): string
    {
        return $this->logoConfig['formats_text'];
    }
    
    public function getMaxSize(): int
    {
        return $this->logoConfig['max_size'];
    }

    public function getMaxSizeText(): string
    {
        return $this->logoConfig['max_size_text'];
    }

    public function getDefaultPath(): string
    {
        return $this->logoConfig['default_path'];
    }

    public function getSquare(): array
    {
        return $this->logoConfig['square'];
    }

    public function getRectangle(): array
    {
        return $this->logoConfig['rectangle'];
    }

    /**
     * Retorna a lista de Viewports para o formulário.
     */
    public function getViewports(string $currentProportionName): array
    {
        $viewports = [];
        foreach (['square', 'rectangle'] as $type) {
            if (!isset($this->logoConfig[$type])) {
                continue;
            }
            $config = $this->logoConfig[$type];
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
            if (!isset($this->logoConfig[$type])) {
                continue;
            }
            $config = $this->logoConfig[$type];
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