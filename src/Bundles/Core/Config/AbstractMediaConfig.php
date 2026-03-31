<?php

namespace App\Bundles\Core\Config;

use App\Model\ViewportDefinition;
use Symfony\Component\DependencyInjection\ParameterBag\ParameterBagInterface;

abstract class AbstractMediaConfig
{
    public function __construct(
        protected readonly ParameterBagInterface $parameters
    ) {}

    /**
     * Define o prefixo da chave no ParameterBag (ex: commercial_bundle.logo)
     */
    abstract protected function getParameterPrefix(): string;

    /**
     * Método para buscar parâmetros dinamicamente baseado no prefixo
     */
    protected function get(string $key): mixed
    {
        return $this->parameters->get($this->getParameterPrefix() . '.' . $key);
    }

    public function getDefaultPath(): string { return $this->get('default_path'); }
    public function getFormats(): array { return $this->get('formats'); }
    public function getMaxSize(): int { return $this->get('max_size'); }
    public function getProportions(): array { return $this->get('proportions'); }

    public function getProportionData(string $name): ?array 
    {
        return $this->getProportions()[$name] ?? null;
    }

    public function getMaxSizeText(): string 
    {
        return ($this->getMaxSize() / 1000000) . 'MB';
    }

    public function getFormatsField(): string 
    {
        return implode(',', $this->getFormats());
    }

    public function getFormatsText(): string 
    {
        $formats = array_map(fn($m) => strtoupper(str_replace(['image/', 'jpeg'], ['', 'JPG'], $m)), $this->getFormats());
        $last = array_pop($formats);
        return $formats ? implode(', ', $formats) . ' ou ' . $last : $last;
    }

    public function getViewPortsField(string $proportionName, bool $single = false): string
    {
        $proportions = $this->getProportions();

        // Se for single, filtra apenas a proporção atual
        if ($single) {
            $proportions = array_intersect_key($proportions, [$proportionName => null]);
        }

        $viewports = [];
        foreach ($proportions as $name => $config) {
            $viewports[] = (new ViewportDefinition(
                width: $config['width'],
                height: $config['height'],
                label: $config['label'],
                proportionName: $name,
                svg: $this->getProportionSvg($name),
                isDefault: $proportionName === $name
            ))->toArray();
        }

        return json_encode($viewports, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }

    public function getViewports(string $currentProportionName): array
    {
        $viewports = [];
        foreach ($this->getProportions() as $name => $config) {
            $viewports[] = (new ViewportDefinition(
                width: $config['width'],
                height: $config['height'],
                label: $config['label'],
                proportionName: $name,
                svg: $this->getProportionSvg($name),
                isDefault: $currentProportionName === $name
            ))->toArray();
        }
        return $viewports;
    }

    public function getViewPortDefault(string $currentProportionName): string
    {
        $config = $this->getProportionData($currentProportionName);
        if ($config) {
            return (new ViewportDefinition(
                width: $config['width'],
                height: $config['height'],
                label: $config['label'],
                proportionName: $currentProportionName,
                svg: $this->getProportionSvg($currentProportionName),
                isDefault: true
            ))->toJSON();
        }
        return '{}';
    }

    protected function getProportionSvg(string $proportionName): string
    {
        return match($proportionName) {
            'square'    => '<svg class="h-5 w-5 text-gray-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><rect x="4" y="4" width="16" height="16" rx="2" ry="2" /></svg>',
            'rectangle', 'banner' => '<svg class="h-5 w-5 text-gray-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><rect x="3" y="9" width="18" height="6" rx="1" ry="1" /></svg>',
            default     => '',
        };
    }
}