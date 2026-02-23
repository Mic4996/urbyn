<?php

namespace App\Bundles\Core\Config;

use Symfony\Component\DependencyInjection\ParameterBag\ParameterBagInterface;

/**
 * Provedor central de configurações globais do Urbyn.
 */
readonly class AppConfig
{
    public function __construct(
        private ParameterBagInterface $parameters
    ) {}

    public function getAppName(): string
    {
        return $this->parameters->get('app_name');
    }

    public function getAppDomain(): string
    {
        return $this->parameters->get('app.domain');
    }

    // --- Armazenamento ---

    public function getUploadsDir(): string
    {
        return $this->parameters->get('app.uploads_dir');
    }

    public function getInternalFilesDir(): string
    {
        return $this->parameters->get('app.internal_files_dir');
    }

    // --- Integrações ---

    public function getGoogleMapsKey(): string
    {
        return $this->parameters->get('api.google_maps_api_key');
    }

    public function getStripePublicKey(): string
    {
        return $this->parameters->get('stripe.public_key');
    }
}