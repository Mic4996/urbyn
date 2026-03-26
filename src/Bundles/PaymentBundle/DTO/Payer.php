<?php

namespace App\Bundles\PaymentBundle\DTO;

use App\Entity\UserAddress;

/**
 * DTO Agnóstico de Gateway para representar o pagador.
 */
class Payer
{
    private string $firstName;
    private string $lastName;
    private string $email;
    private string $documentType;
    private string $documentNumber;
    private ?UserAddress $address = null;

    public function __construct(
        string $fullName,
        string $email,
        string $documentNumber,
        string $documentType = 'CPF'
    ) {
        $this->parseName($fullName);
        $this->setEmail($email);
        $this->setIdentification($documentNumber, $documentType);
    }

    private function parseName(string $fullName): void
    {
        $fullName = trim(preg_replace('/\s+/', ' ', $fullName));
        if (empty($fullName)) {
            throw new \InvalidArgumentException('O nome do pagador é obrigatório.');
        }

        $parts = explode(' ', $fullName, 2);
        $this->firstName = $parts[0];
        // Mantemos a redundância aqui pois é uma regra de segurança comum em quase todos os gateways
        $this->lastName = $parts[1] ?? $this->firstName;
    }

    private function setEmail(string $email): void
    {
        $this->email = trim($email);
        if (!filter_var($this->email, FILTER_VALIDATE_EMAIL)) {
            throw new \InvalidArgumentException("O email '{$email}' é inválido.");
        }
    }

    private function setIdentification(string $number, string $type): void
    {
        $this->documentNumber = preg_replace('/\D/', '', $number);
        $this->documentType = strtoupper(trim($type));

        if (empty($this->documentNumber)) {
            throw new \InvalidArgumentException('Documento inválido.');
        }
    }

    public function setAddress(?UserAddress $address): self
    {
        $this->address = $address;
        return $this;
    }

    // Getters puros (Sem formatação de array de gateway)
    public function getFirstName(): string { return $this->firstName; }
    public function getLastName(): string { return $this->lastName; }
    public function getFullName(): string { return $this->firstName . ' ' . $this->lastName; }
    public function getEmail(): string { return $this->email; }
    public function getDocumentNumber(): string { return $this->documentNumber; }
    public function getDocumentType(): string { return $this->documentType; }
    public function getAddress(): ?UserAddress { return $this->address; }

    // Helps
    public function mapToMp(): array
    {
        $data = [
            "email" => $this->email,
            "first_name" => $this->firstName,
            "last_name" => $this->lastName,
            "identification" => [
                "type" => $this->documentType,
                "number" => $this->documentNumber
            ]
        ];

        if ($addr = $this->address) {
            $data["address"] = [
                "zip_code"      => preg_replace('/\D/', '', $addr->getPostalCode()),
                "street_name"   => $addr->getStreet(),
                "street_number" => $addr->getNumber() ?? "SN",
                "city"          => ["name" => $addr->getCity()],
                "federal_unit"  => strtoupper($addr->getState() ?? '')
            ];
        }

        return $data;
    }

    public function mapToStripeCustomer(): array
    {
        $data = [
            "name"  => $this->getFullName(),
            "email" => $this->email,
        ];

        if ($addr = $this->address) {
            $data["address"] = [
                "line1"       => $addr->getStreet() . ($addr->getNumber() ? ", " . $addr->getNumber() : ""),
                "postal_code" => preg_replace('/\D/', '', $addr->getPostalCode()),
                "city"        => $addr->getCity(),
                "state"       => $addr->getState(),
                "country"     => "BR"
            ];
        }

        return $data;
    }
}