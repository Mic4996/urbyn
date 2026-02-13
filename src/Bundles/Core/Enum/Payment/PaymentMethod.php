<?php

namespace App\Bundles\Core\Enum\Payment;

enum PaymentMethod: string
{
    // Métodos Online (Gateway)
    case PIX = 'pix';
    case CREDIT_CARD = 'credit_card';
    case TICKET = 'ticket';

    // Métodos Físicos (On Delivery)
    case CASH = 'cash';
    case CARD_POS = 'card_pos'; // Maquininha
    case PIX_DELIVERY = 'pix_delivery';

    /**
     * Retorna o label amigável para a UI.
     */
    public function getLabel(): string
    {
        return match($this) {
            self::PIX => 'PIX Online',
            self::CREDIT_CARD => 'Cartão de Crédito',
            self::TICKET => 'Boleto Bancário',
            self::CASH => 'Dinheiro',
            self::CARD_POS => 'Cartão na Maquininha',
            self::PIX_DELIVERY => 'Pix Presencial',
        };
    }

    /**
     * Ícones proeminentes seguindo o padrão Lucide.
     */
    public function getIcon(): string
    {
        return match($this) {
            self::PIX, self::PIX_DELIVERY => 'lucide:qr-code',
            self::CREDIT_CARD, self::CARD_POS => 'lucide:credit-card',
            self::TICKET => 'lucide:barcode',
            self::CASH => 'lucide:banknote',
        };
    }

    /**
     * Identifica se o método é processado online ou presencialmente.
     * Útil para decidir se exibe o botão "Pagar Agora".
     */
    public function isOnline(): bool
    {
        return in_array($this, [self::PIX, self::CREDIT_CARD, self::TICKET]);
    }

    /**
     * Cores para o sistema de círculos coloridos.
     */
    public function getColorClass(): string
    {
        return match($this) {
            self::PIX, self::PIX_DELIVERY => 'text-emerald-500 bg-emerald-50 dark:bg-emerald-950/30',
            self::CREDIT_CARD, self::CARD_POS => 'text-indigo-500 bg-indigo-50 dark:bg-indigo-950/30',
            self::TICKET => 'text-amber-500 bg-amber-50 dark:bg-amber-950/30',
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
    
}
