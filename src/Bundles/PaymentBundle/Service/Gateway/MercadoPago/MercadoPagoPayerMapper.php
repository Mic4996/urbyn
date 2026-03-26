<?php

namespace App\Bundles\PaymentBundle\Service\Gateway\MercadoPago;

use App\Bundles\PaymentBundle\DTO\Payer;

class MercadoPagoPayerMapper
{
    public function map(Payer $payer): array
    {
        $data = [
            "email" => $payer->getEmail(),
            "first_name" => $payer->getFirstName(),
            "last_name" => $payer->getLastName(),
            "identification" => [
                "type" => $payer->getDocumentType(),
                "number" => $payer->getDocumentNumber()
            ]
        ];

        if ($addr = $payer->getAddress()) {
            $data["address"] = [
                "zip_code"      => preg_replace('/\D/', '', $addr->getPostalCode()),
                "street_name"   => $addr->getStreet(),
                "street_number" => $addr->getNumber() ?? "SN",
                "neighborhood"  => $addr->getNeighborhood(),
                "city"          => [
                    "name" => $addr->getCity()
                ],
                "federal_unit"  => strtoupper($addr->getState() ?? '')
            ];
        }

        return $data;
    }
}