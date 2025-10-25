<?php

namespace App\Enum;

/**
 * Define os métodos de pagamento suportados no checkout para confirmação manual.
 */
enum PaymentMethod: string
{
    case ONLINE = 'online'; // Stripe / MercadoPago
    case PIX_MANUAL = 'pix_manual';
    case CASH_ON_DELIVERY = 'cash_on_delivery'; // Pagamento na entrega/retirada

    /**
     * Retorna o label amigável para exibição na UI.
     */
    public function getLabel(): string
    {
        return match($this) {
            self::ONLINE => 'Pagamento Online',
            self::PIX_MANUAL => 'PIX (Manual)',
            self::CASH_ON_DELIVERY => 'Pagamento na Entrega/Retirada',
        };
    }

    // Icone lucide
    public function getIcon(): string
    {
        return match($this) {
            self::ONLINE => 'lucide:credit-card',
            self::PIX_MANUAL => 'lucide:qr-code',
            self::CASH_ON_DELIVERY => 'lucide:dollar-sign',
        };
    }

   
    /**
     * Retorna um texto de ajuda/descrição para o método de pagamento.
     */
    public function getHelp(): string
    {
        return match($this) {
            self::ONLINE => 'Pague com cartão de crédito ou débito.',
            self::PIX_MANUAL => 'Você receberá os dados do PIX após a confirmação do pedido.',
            self::CASH_ON_DELIVERY => 'Pague no momento da entrega ou retirada do pedido.',
        };
    }
    

    public function isOnline(): bool
    {
        return $this === self::ONLINE;
    }

    public function isPixManual(): bool
    {
        return $this === self::PIX_MANUAL;
    }

    public function isCashOnDelivery(): bool
    {
        return $this === self::CASH_ON_DELIVERY;
    }

}
