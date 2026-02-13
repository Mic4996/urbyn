<?php

namespace App\Bundles\Core\Enum\Payment;

/**
 * Define o fluxo de pagamento do pedido: se processado pela plataforma ou presencialmente.
 */
enum PaymentFlow: string
{
    case ONLINE = 'online'; // Processado via Stripe / MercadoPago / Gateway
    case ON_DELIVERY = 'on_delivery'; // Pagamento direto ao estabelecimento (Entrega/Retirada)

    /**
     * Retorna o label amigável para exibição na UI.
     */
    public function getLabel(): string
    {
        return match($this) {
            self::ONLINE => 'Pagamento Online',
            self::ON_DELIVERY => 'Pagamento na Entrega/Retirada',
        };
    }

    /**
     * Icone lucide para manter o padrão visual clean com ícones proeminentes.
     */
    public function getIcon(): string
    {
        return match($this) {
            self::ONLINE => 'lucide:shield-check',
            self::ON_DELIVERY => 'lucide:hand-coins', // Hand-coins combina bem com entrega/retirada
        };
    }

    /**
     * Retorna um texto de ajuda/descrição para o fluxo de pagamento.
     */
    public function getHelp(): string
    {
        return match($this) {
            self::ONLINE => 'Pague com total segurança via cartão ou pix diretamente pelo site.',
            self::ON_DELIVERY => 'Pague no momento da entrega ou retirada utilizando cartão, dinheiro ou o que o local aceitar.',
        };
    }

    public function isOnline(): bool
    {
        return $this === self::ONLINE;
    }

    public function isOnDelivery(): bool
    {
        return $this === self::ON_DELIVERY;
    }
}