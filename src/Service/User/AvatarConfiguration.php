<?php

namespace App\Service\User;

use App\Model\ViewportDefinition;

class AvatarConfiguration
{
    private array $avatarConfig;

    public function __construct(array $avatarConfig)
    {
        $this->avatarConfig = $avatarConfig;
    }

    public function getFormats(): string
    {
        return $this->avatarConfig['formats'];
    }

    public function getFormatsText(): string
    {
        return $this->avatarConfig['formats_text'];
    }
    
    public function getMaxSize(): int
    {
        return $this->avatarConfig['max_size'];
    }

    public function getMaxSizeText(): string
    {
        return $this->avatarConfig['max_size_text'];
    }

    public function getDefaultPath(): string
    {
        return $this->avatarConfig['default_path'];
    }

    public function getSquare(): array
    {
        return $this->avatarConfig['square'] ?? [];
    }

    public function getRectangle(): array
    {
        return $this->avatarConfig['rectangle'] ?? [];
    }

    /**
     * Retorna a lista de Viewports para o formulário.
     */
    public function getViewports(string $currentProportionName): array
    {
        $viewports = [];
        foreach (['square', 'rectangle'] as $type) {
            if (!isset($this->avatarConfig[$type])) {
                continue;
            }
            $config = $this->avatarConfig[$type];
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
            if (!isset($this->avatarConfig[$type])) {
                continue;
            }
            $config = $this->avatarConfig[$type];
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