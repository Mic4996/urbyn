<?php

namespace App\Bundles\Core\Config;

use Symfony\Component\DependencyInjection\ParameterBag\ParameterBagInterface;

readonly class PhoneValidationConfig
{
    public function __construct(
        private ParameterBagInterface $parameters
    ) {}

    private function get(string $key): mixed
    {
        return $this->parameters->get('core_bundle.phone_validation.' . $key);
    }

    public function getApiKey(): string
    {
        return (string) $this->get('api_key');
    }
    
    public function getDefaultCountry(): string
    {
        return (string) $this->get('default_country');
    }
}