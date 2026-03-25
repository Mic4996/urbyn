<?php

namespace App\Bundles\Core\Enum\Payment;

enum PaymentMethod: string
{
    // Métodos Online (Gateway)
    case PIX = 'pix';
    case CREDIT_CARD = 'credit_card';
    case TICKET = 'ticket';

    // Métodos Internos
    case STORE_CREDIT = 'store_credit';

    // Métodos Físicos (On Delivery)
    case CASH = 'cash';
    case CARD_POS = 'card_pos'; 
    case PIX_DELIVERY = 'pix_delivery';

    public function getLabel(): string
    {
        return match($this) {
            self::PIX => 'PIX Online',
            self::CREDIT_CARD => 'Cartão de Crédito',
            self::TICKET => 'Boleto Bancário',
            self::STORE_CREDIT => 'Crédito da Loja',
            self::CASH => 'Dinheiro',
            self::CARD_POS => 'Cartão na Maquininha',
            self::PIX_DELIVERY => 'Pix Presencial',
        };
    }

    public function getIcon(): string
    {
        return match($this) {
            self::PIX, self::PIX_DELIVERY => 'lucide:qr-code',
            self::CREDIT_CARD, self::CARD_POS => 'lucide:credit-card',
            self::TICKET => 'lucide:barcode',
            self::STORE_CREDIT => 'lucide:wallet',
            self::CASH => 'lucide:banknote',
        };
    }

    public function getColorClass(): string
    {
        return match($this) {
            self::PIX, self::PIX_DELIVERY => 'text-emerald-500 bg-emerald-50 dark:bg-emerald-950/30',
            self::CREDIT_CARD, self::CARD_POS => 'text-zinc-500 bg-zinc-50 dark:bg-zinc-950/50',
            self::TICKET => 'text-amber-500 bg-amber-50 dark:bg-amber-950/30',
            self::STORE_CREDIT => 'text-purple-500 bg-purple-50 dark:bg-purple-950/30',
            self::CASH => 'text-green-600 bg-green-50 dark:bg-green-950/30',
        };
    }

    public function toStripeIdentifier(): ?string
    {
        return match($this) {
            self::PIX         => 'pix',
            self::CREDIT_CARD => 'card',
            self::TICKET      => 'boleto',
            default           => null,
        };
    }

    public function toMercadoPagoIdentifier(): ?string
    {
        return match($this) {
            self::PIX         => 'pix',
            self::CREDIT_CARD => 'credit_card',
            self::TICKET      => 'ticket',
            default           => null,
        };
    }

    public function isOnline(): bool
    {
        return match($this) {
            self::PIX, self::CREDIT_CARD, self::TICKET => true,
            default => false,
        };
    }

    public function isPhysical(): bool
    {
        return match($this) {
            self::CASH, self::CARD_POS, self::PIX_DELIVERY => true,
            default => false,
        };
    }

    // is pix
    public function isPix(): bool
    {
        return match($this) {
            self::PIX, self::PIX_DELIVERY => true,
            default => false,
        };
    }

    // is online pix
    public function isPixOnline(): bool
    {
        return match($this) {
            self::PIX => true,
            default => false,
        };
    }

    public function isTicket(): bool
    {
        return match($this) {
            self::TICKET => true,
            default => false,
        };
    }

    public function isCreditCard(): bool
    {
        return match($this) {
            self::CREDIT_CARD => true,
            default => false,
        };
    }

}
