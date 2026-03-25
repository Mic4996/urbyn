<?php

namespace App\Bundles\PaymentBundle\DTO;

use App\Bundles\Core\Enum\Payment\PaymentMethod;
use App\Bundles\PaymentBundle\Entity\Payment;

class PaymentViewDto 
{
    public bool $isPaid = false;
    public bool $needsAction = false; 
    public ?PaymentMethod $paymentMethod = null;
    
    // --- Campos Gerais ---
    public ?string $checkoutUrl = null;
    public ?\DateTimeInterface $expiresAt = null;
    public ?Payment $activePayment = null;
    public array $history = [];

    // --- Específico: PIX ---
    public ?string $pixCopyPaste = null;
    public ?string $pixQrCodeBase64 = null;

    // --- Específico: TICKET ---
    public ?string $ticketBarcode = null;
    public ?string $ticketPdfUrl = null;

    /**
     * Atalhos semânticos para facilitar a lógica na Twig
     */
    public function isPix(): bool 
    {
        return $this->paymentMethod?->isPixOnline();
    }

    public function isTicket(): bool 
    {
        return $this->paymentMethod?->isTicket();
    }

    public function isCreditCard(): bool 
    {
        return $this->paymentMethod?->isCreditCard();
    }

    /**
     * Verifica se o método atual exige um redirecionamento externo
     */
    public function hasExternalCheckout(): bool
    {
        return !empty($this->checkoutUrl);
    }
}