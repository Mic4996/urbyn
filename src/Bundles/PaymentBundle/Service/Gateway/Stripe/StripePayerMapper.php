<?php

namespace App\Bundles\PaymentBundle\Service\Gateway\Stripe;

use App\Bundles\PaymentBundle\DTO\Payer;

class StripePayerMapper
{
    public function map(Payer $payer): array
    {
        $data = [
            "name"  => $payer->getFullName(),
            "email" => $payer->getEmail(),
        ];

        if ($addr = $payer->getAddress()) {
            // O Stripe prefere o formato ISO 3166-1 alpha-2 para o país
            $data["address"] = [
                "line1"       => $this->formatLine1($addr),
                "postal_code" => preg_replace('/\D/', '', $addr->getPostalCode()),
                "city"        => $addr->getCity(),
                "state"       => strtoupper($addr->getState() ?? ''),
                "country"     => "BR"
            ];
        }

        return $data;
    }

    /**
     * Formata a primeira linha do endereço (Rua + Número + Bairro)
     */
    private function formatLine1($addr): string
    {
        $parts = [$addr->getStreet()];
        
        if ($addr->getNumber()) {
            $parts[] = $addr->getNumber();
        }
        
        if ($addr->getNeighborhood()) {
            $parts[] = '- ' . $addr->getNeighborhood();
        }

        return implode(' ', $parts);
    }
}