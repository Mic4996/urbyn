<?php

namespace App\Bundles\PaymentBundle\DTO;

use App\Bundles\PaymentBundle\Entity\Payment;

class PaymentViewDto {
    public bool $isPaid = false;
    public bool $needsAction = false; // Se precisa pagar
    public ?string $type = null; // 'url', 'qrcode'
    public ?string $data = null; // A URL ou o código do PIX
    public ?string $qrCodeBase64 = null; // Imagem do QR Code se houver
    public ?\DateTimeInterface $expiresAt = null;
    public ?Payment $lastPayment = null;
    public array $history = [];
}