<?php

namespace App\Bundles\Core\Service\Platform\Validation;

use App\Bundles\Core\Config\PhoneValidationConfig;
use Symfony\Contracts\HttpClient\HttpClientInterface;

class PhoneValidator
{
    private const API_URL = 'https://apilayer.net/api/validate';

    public function __construct(
        private readonly HttpClientInterface $httpClient,
        private readonly PhoneValidationConfig $config
    ) {}

    public function isValid(string $phoneNumber): bool
    {
        $validation = $this->validate($phoneNumber);
        return $validation['is_valid'];
    }

    public function validate(string $phoneNumber): array
    {
        try {
            $response = $this->httpClient->request('GET', self::API_URL, [
                'query' => [
                    'access_key'   => $this->config->getApiKey(),
                    'number'       => $phoneNumber,
                    'country_code' => $this->config->getDefaultCountry(),
                    'format'       => 1
                ]
            ]);

            $data = $response->toArray();

            return [
                'is_valid'  => $data['valid'] ?? false,
                'type'      => $data['line_type'] ?? 'unknown',
                'carrier'   => $data['carrier'] ?? 'unknown',
                'formatted' => $data['international_format'] ?? $phoneNumber,
                'raw'       => $data
            ];
        } catch (\Exception $e) {
            return [
                'is_valid' => false,
                'error'    => $e->getMessage(),
                'raw'      => []
            ];
        }
    }
}