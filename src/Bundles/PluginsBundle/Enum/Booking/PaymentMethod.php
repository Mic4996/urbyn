<?php

namespace App\Bundles\PluginsBundle\Enum\Booking;

/**
 * Define os métodos de pagamento suportados no checkout para confirmação manual.
 */
enum PaymentMethod: string
{
    case PIX_MANUAL = 'pix_manual';
    case ON_DELIVERY = 'on_delivery'; // Pagamento na Entrega/Retirada

    /**
     * Retorna o label amigável para exibição na UI.
     */
    public function getLabel(): string
    {
        return match($this) {
            self::PIX_MANUAL => 'PIX (Manual)',
            self::ON_DELIVERY => 'Pagamento na Entrega/Retirada',
        };
    }
   
    /**
     * Retorna um texto de ajuda/descrição para o método de pagamento.
     */
    public function getHelp(): string
    {
        return match($this) {
            self::PIX_MANUAL => 'Você receberá os dados do PIX após a confirmação do pedido.',
            self::ON_DELIVERY => 'Pague no momento da entrega ou retirada do pedido.',
        };
    }
    

}
