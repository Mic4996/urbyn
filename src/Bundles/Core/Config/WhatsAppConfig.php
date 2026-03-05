<?php

namespace App\Bundles\Core\Config;

use Symfony\Component\DependencyInjection\ParameterBag\ParameterBagInterface;

readonly class WhatsAppConfig
{
    public function __construct(
        private ParameterBagInterface $parameters
    ) {}

    private function get(string $key): mixed
    {
        return $this->parameters->get('core_bundle.whatsapp_api.' . $key);
    }

    public function getApiUrl(): string
    {
        return (string) $this->get('api_url');
    }

    public function getToken(): string
    {
        return (string) $this->get('token');
    }

    public function getPhoneNumberId(): string
    {
        return (string) $this->get('phone_number_id');
    }

    public function getBusinessAccountId(): string
    {
        return (string) $this->get('business_account_id');
    }
}