<?php

namespace App\Bundles\PaymentBundle\Service\Gateway\MercadoPago\Payment;

use App\Entity\UserAddress;

class Payer
{
    private string $firstName;
    private string $lastName;
    private string $email;
    private string $documentType;
    private string $documentNumber;
    private array $address = [];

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

    /**
     * Divide o nome completo garantindo que o last_name não seja vazio.
     * Se o usuário tiver apenas um nome, repetimos no sobrenome para evitar erro 400 no MP.
     */
    private function parseName(string $fullName): void
    {
        $fullName = trim(preg_replace('/\s+/', ' ', $fullName));

        if (empty($fullName)) {
            throw new \InvalidArgumentException('O nome do pagador é obrigatório.');
        }

        $parts = explode(' ', $fullName, 2);
        
        $this->firstName = $parts[0];
        // O Mercado Pago exige first_name E last_name. Se não houver sobrenome, usamos o nome.
        $this->lastName = $parts[1] ?? $this->firstName;
    }

    private function setEmail(string $email): void
    {
        $email = trim($email);
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new \InvalidArgumentException("O email '{$email}' é inválido.");
        }

        $this->email = $email;
    }

    private function setIdentification(string $number, string $type): void
    {
        $cleanNumber = preg_replace('/\D/', '', $number);

        if (empty($cleanNumber)) {
            throw new \InvalidArgumentException('O número do documento (CPF/CNPJ) é inválido.');
        }

        $this->documentNumber = $cleanNumber;
        $this->documentType = strtoupper(trim($type));
    }

    /**
     * Mapeia a entidade UserAddress do Urbyn para o formato do Mercado Pago
     */
    public function setAddress(?UserAddress $userAddress = null): self
    {
        if (!$userAddress) {
            $this->address = [];
            return $this;
        }

        $this->address = [
            "zip_code"      => preg_replace('/\D/', '', $userAddress->getPostalCode()),
            "street_name"   => $userAddress->getStreet(),
            "street_number" => $userAddress->getNumber() ?? "SN", // MP exige número
            "neighborhood"  => $userAddress->getNeighborhood(),
            "city"          => $userAddress->getCity(),
            "federal_unit"  => strtoupper($userAddress->getState()) // UF (ex: SP, RJ)
        ];

        return $this;
    }

    public function toArray(): array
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

        if (!empty($this->address)) {
            $data["address"] = $this->address;
        }

        return $data;
    }
}